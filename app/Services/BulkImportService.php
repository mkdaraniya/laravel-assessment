<?php

namespace App\Services;

use App\Models\User;
use App\Models\ImportLog;
use App\Models\Upload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BulkImportService
{
    public function importUsersAsync(string $csvPath, string $filename): ImportLog
    {
        $importLog = ImportLog::create([
            'type' => 'users',
            'filename' => $filename,
            'total_rows' => 0,
            'status' => 'pending'
        ]);

        $chunkSize = 500;
        $rows = [];
        if (($handle = fopen($csvPath, 'r')) !== false) {
            $headers = fgetcsv($handle); // read header
            $current = 0;

            while (($row = fgetcsv($handle)) !== false) {
                $rows[] = $row;
                $current++;

                if (count($rows) === $chunkSize) {
                    $tempCsv = $this->createTempCsv($headers, $rows);
                    \App\Jobs\ProcessBulkImport::dispatch($tempCsv, $importLog->id);
                    $rows = []; // reset for next chunk
                }
            }

            if (!empty($rows)) {
                $tempCsv = $this->createTempCsv($headers, $rows);
                \App\Jobs\ProcessBulkImport::dispatch($tempCsv, $importLog->id);
            }

            fclose($handle);
        }

        return $importLog;
    }

    /**
     * Create a temporary CSV file from chunk
     */
    private function createTempCsv(array $headers, array $rows): string
    {
        $tempPath = storage_path('app/temp/' . uniqid('chunk_') . '.csv');
        $file = fopen($tempPath, 'w');
        fputcsv($file, $headers);
        foreach ($rows as $row) {
            fputcsv($file, $row);
        }
        fclose($file);
        return $tempPath;
    }

    public function importUsers(string $csvPath, int $importLogId): array
    {
        $total = 0;
        $imported = 0;
        $updated = 0;
        $invalid = 0;
        $duplicates = 0;
        $errors = [];
        $seenEmails = [];
        $current = 0;

        try {
            $importLog = ImportLog::findOrFail($importLogId);
            $importLog->update(['status' => 'processing']);

            // Count total rows first
            $lineCount = 0;
            $handle = fopen($csvPath, 'r');
            if ($handle !== false) {
                while (($line = fgets($handle)) !== false) {
                    if (trim($line) === '') {
                        continue;
                    }
                    $lineCount++;
                }
                fclose($handle);
            }

            $total = max(0, $lineCount - 1);
            $importLog->update(['total_rows' => $total]);

            // bulk upsert
            $rowsForUpsert = [];
            $emails = [];
            $imageFilenames = [];

            if (($handle = fopen($csvPath, 'r')) !== false) {
                $headers = fgetcsv($handle);
                while (($row = fgetcsv($handle)) !== false) {
                    $current++;

                    // Column count mismatch
                    if (count($row) < count($headers) || count($row) !== count($headers)) {
                        $invalid++;
                        $errors[] = "Row {$current}: Column count mismatch";
                        $this->updateProgress($importLog, $imported, $updated, $invalid, $duplicates, $current);
                        continue;
                    }

                    $data = array_combine($headers, $row);

                    $validator = Validator::make($data, [
                        'name' => 'required|string|max:255',
                        'email' => 'required|email',
                        'phone' => 'nullable|string|max:20',
                        'date_of_birth' => 'nullable|date',
                        'address' => 'nullable|string|max:500',
                        'primary_image_filename' => 'nullable|string',
                    ]);

                    if ($validator->fails()) {
                        $invalid++;
                        $errors[] = "Row {$current}: " . implode(', ', $validator->errors()->all());
                        $this->updateProgress($importLog, $imported, $updated, $invalid, $duplicates, $current);
                        continue;
                    }

                    $email = trim($data['email']);

                    // Duplicate within the chunk
                    if (isset($seenEmails[$email])) {
                        $duplicates++;
                        $errors[] = "Row {$current}: Duplicate email {$email}";
                        $this->updateProgress($importLog, $imported, $updated, $invalid, $duplicates, $current);
                        continue;
                    }

                    $seenEmails[$email] = true;

                    // collect for mapping uploads and bulk upsert
                    $emails[] = $email;
                    if (!empty($data['primary_image_filename'])) {
                        $imageFilenames[] = $data['primary_image_filename'];
                    }

                    $rowsForUpsert[] = [
                        'raw' => $data,
                        'row_index' => $current,
                    ];

                    $this->updateProgress($importLog, $imported, $updated, $invalid, $duplicates, $current);
                }
                fclose($handle);
            } else {
                $errors[] = "Failed to open CSV file.";
                Log::error("BulkImportService importUsers: Failed to open CSV file at path {$csvPath}");
            }

            if (empty($rowsForUpsert)) {
                if (file_exists($csvPath)) {
                    unlink($csvPath);
                }
                $status = empty($errors) ? 'completed' : ($imported + $updated > 0 ? 'completed' : 'failed');
                $importLog->update([
                    'total_rows' => $total,
                    'imported_rows' => $imported,
                    'updated_rows' => $updated,
                    'invalid_rows' => $invalid,
                    'duplicate_rows' => $duplicates,
                    'errors' => $errors,
                    'status' => $status
                ]);

                return [
                    'total' => $total,
                    'imported' => $imported,
                    'updated' => $updated,
                    'invalid' => $invalid,
                    'duplicates' => $duplicates,
                    'errors' => $errors,
                    'status' => $status
                ];
            }

            $uploadMap = [];
            if (!empty($imageFilenames)) {
                $uploadMap = Upload::whereIn('original_filename', array_values(array_unique($imageFilenames)))
                    ->pluck('id', 'original_filename')
                    ->toArray();
            }

            $existingEmails = [];
            if (!empty($emails)) {
                $existingEmails = User::whereIn('email', array_values(array_unique($emails)))
                    ->pluck('email')
                    ->toArray();
                $existingEmails = array_flip($existingEmails);
            }

            // bulk upsert
            $now = date('Y-m-d H:i:s');
            $upsertRows = [];
            foreach ($rowsForUpsert as $item) {
                $data = $item['raw'];
                $email = trim($data['email']);

                $rowUser = [
                    'name' => $data['name'],
                    'email' => $email,
                    'phone' => $data['phone'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'address' => $data['address'] ?? null,
                    'primary_image_id' => $data['primary_image_filename'] && isset($uploadMap[$data['primary_image_filename']])
                        ? $uploadMap[$data['primary_image_filename']]
                        : null,
                    'password' => bcrypt('default_password'),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $upsertRows[] = $rowUser;

                if (isset($existingEmails[$email])) {
                    $updated++;
                } else {
                    $imported++;
                }
            }

            $batchSize = 500;
            $batches = array_chunk($upsertRows, $batchSize);
            foreach ($batches as $batch) {
                try {
                    // unique key: email
                    // update columns: do NOT overwrite password on update
                    DB::table('users')->upsert(
                        $batch,
                        ['email'],
                        ['name', 'phone', 'date_of_birth', 'address', 'primary_image_id', 'updated_at']
                    );
                } catch (\Exception $e) {
                    // If upsert fails, log and mark rows as invalid
                    Log::error("BulkImportService importUsers bulk upsert error: " . $e->getMessage(), ['csvPath' => $csvPath]);
                    // mark all rows in this batch as invalid (best-effort)
                    $invalid += count($batch);
                    foreach ($batch as $brow) {
                        $errors[] = "Bulk insert failed for email: " . ($brow['email'] ?? 'unknown');
                    }
                }
            }

            $status = empty($errors) ? 'completed' : ($imported + $updated > 0 ? 'completed' : 'failed');

            $importLog->update([
                'total_rows' => $total,
                'imported_rows' => $imported,
                'updated_rows' => $updated,
                'invalid_rows' => $invalid,
                'duplicate_rows' => $duplicates,
                'errors' => array_merge($importLog->errors ?? [], $errors),
                'status' => $status
            ]);

            if (file_exists($csvPath)) {
                unlink($csvPath);
            }

            return [
                'total' => $total,
                'imported' => $imported,
                'updated' => $updated,
                'invalid' => $invalid,
                'duplicates' => $duplicates,
                'errors' => $errors,
                'status' => $status
            ];
        } catch (\Throwable $e) {
            Log::error("BulkImportService importUsers error: " . $e->getMessage(), [
                'csvPath' => $csvPath,
                'importLogId' => $importLogId,
                'trace' => $e->getTraceAsString()
            ]);
            return [
                'total' => $total,
                'imported' => $imported,
                'updated' => $updated,
                'invalid' => $invalid,
                'duplicates' => $duplicates,
            ];
        }
    }

    private function updateProgress(ImportLog $importLog, int $imported, int $updated, int $invalid, int $duplicates, int $current): void
    {
        if ($current % 100 === 0 || $current === $importLog->total_rows) {
            $importLog->update([
                'imported_rows' => $imported,
                'updated_rows' => $updated,
                'invalid_rows' => $invalid,
                'duplicate_rows' => $duplicates,
            ]);
        }
    }

    public function generateSampleCsv(): string
    {
        $csvContent = "name,email,phone,date_of_birth,address,primary_image_filename\n";
        $csvContent .= "John Doe,john@example.com,1234567890,1990-01-01,123 Main St,image1.jpg\n";
        $csvContent .= "Jane Smith,jane@example.com,0987654321,1985-05-15,456 Oak Ave,image2.png\n";
        $csvContent .= "Alice Williams,alice@example.com,,1988-12-10,321 Elm Dr,\n"; // no image
        $csvContent .= "Mike Davis,mike@example.com,9999999999,1995-07-25,555 Maple Rd,image3.jpg\n";
        $csvContent .= "Bob Johnson,bob@example.com,5555551234,1992-03-20,789 Pine St,image4.png\n";
        $csvContent .= "John Doe Duplicate,john@example.com,1112223333,1991-01-01,Some Address,image5.jpg\n";
        $csvContent .= ",,,,,\n"; // completely empty row
        $csvContent .= "Invalid Email,invalid-email,1234567890,1990-01-01,No Address,image6.jpg\n";
        $csvContent .= "Invalid Date,date@example.com,1234567890,1990-30-01,No Address,image7.png\n";
        return $csvContent;
    }
}
