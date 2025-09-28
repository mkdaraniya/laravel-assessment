<?php

namespace Tests\Unit;

use App\Models\ImportLog;
use App\Models\User;
use App\Services\BulkImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BulkImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private BulkImportService $importService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->importService = new BulkImportService();
        Storage::fake('local');
    }

    public function test_upsert_logic_creates_new_users()
    {
        // Define CSV data
        $headers = ['name', 'email', 'phone', 'date_of_birth', 'address', 'primary_image_filename'];
        $data = [
            ['Milind Dararaniya', 'mkdaraniya@gmail.com', '1234567890', '1990-01-01', '123 Main St', '']
        ];


        // Use real filesystem path to match importUsers expectations
        $csvPath = storage_path('app/temp/test.csv');

        // Ensure the temp directory exists
        $tempDir = dirname($csvPath);
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        // Write CSV file using fopen and fputcsv
        $handle = fopen($csvPath, 'w');
        if ($handle === false) {
            $this->fail('Failed to create CSV file at ' . $csvPath);
        }

        // Write headers
        fputcsv($handle, $headers);

        // Write data row
        foreach ($data as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);

        $importLog = ImportLog::create([
            'type' => 'users',
            'filename' => 'test.csv',
            'total_rows' => 0,
            'status' => 'pending',
        ]);

        $result = $this->importService->importUsers($csvPath, $importLog->id);

        // Clean up the file
        if (file_exists($csvPath)) {
            unlink($csvPath);
        }

        $this->assertIsArray($result);
        $this->assertEquals(1, $result['total'], 'Expected total to be 1');
        $this->assertEquals(1, $result['imported'], 'Expected imported to be 1');
        $this->assertEquals(0, $result['updated'], 'Expected updated to be 0');
        $this->assertEquals(0, $result['invalid'], 'Expected invalid to be 0');
        $this->assertEquals(0, $result['duplicates'], 'Expected duplicates to be 0');
        $this->assertDatabaseHas('users', [
            'email' => 'mkdaraniya@gmail.com',
            'name' => 'Milind Dararaniya',
            'phone' => '1234567890',
            'date_of_birth' => '1990-01-01',
            'address' => '123 Main St'
        ]);
    }
}
