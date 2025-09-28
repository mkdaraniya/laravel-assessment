<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Faker\Factory as Faker;

class GenerateMockCsv extends Command
{
    protected $signature = 'generate:mock-csv {--rows=10000} {--filename=mock_users.csv}';
    protected $description = 'Generate mock CSV data for bulk import testing';

    public function handle()
    {
        $rows = (int) $this->option('rows');
        $filename = $this->option('filename');

        $faker = Faker::create();

        $this->info("Generating CSV with {$rows} rows...");

        // Ensure directory exists
        $mockDir = storage_path('app/mock_data');
        if (!is_dir($mockDir)) {
            mkdir($mockDir, 0755, true);
        }

        $csvPath = $mockDir . '/' . $filename;
        $handle = fopen($csvPath, 'w');

        if (!$handle) {
            $this->error('Cannot create CSV file');
            return 1;
        }

        // Write header
        fputcsv($handle, ['name', 'email', 'phone', 'date_of_birth', 'address', 'primary_image_filename']);

        $bar = $this->output->createProgressBar($rows);
        $bar->setFormat('verbose');

        $batchSize = 1000;
        $processedEmails = [];

        for ($i = 0; $i < $rows; $i++) {
            // Generate unique email to avoid duplicates
            do {
                $email = $faker->unique()->safeEmail();
            } while (isset($processedEmails[$email]));

            $processedEmails[$email] = true;

            $dateOfBirth = $faker->optional(0.9)->dateTimeBetween('-80 years', '-18 years');
            $rowData = [
                $faker->name(),
                $email,
                $faker->optional(0.8)->phoneNumber(),
                $dateOfBirth ? $dateOfBirth->format('Y-m-d') : null,
                $faker->optional(0.9)->address(),
            ];

            fputcsv($handle, $rowData);

            $bar->advance();

            // Add some intentional errors for testing (every 10,000 rows)
            if ($i % 10000 == 9999 && $i > 0) {
                // Add invalid email
                fputcsv($handle, [
                    $faker->name(),
                    'invalid-email-' . $i,
                    $faker->phoneNumber(),
                    $faker->dateTimeBetween('-80 years', '-18 years')->format('Y-m-d'),
                    $faker->address(),
                    ''
                ]);

                // Add missing name
                fputcsv($handle, [
                    '',
                    $faker->unique()->safeEmail(),
                    $faker->phoneNumber(),
                    $faker->dateTimeBetween('-80 years', '-18 years')->format('Y-m-d'),
                    $faker->address(),
                    ''
                ]);
            }

            // Add some duplicates (every 50,000 rows)
            if ($i % 50000 == 49999 && $i > 0) {
                // Duplicate the current email
                fputcsv($handle, [
                    $faker->name() . ' Duplicate',
                    $email, // Same email as current
                    $faker->phoneNumber(),
                    $faker->dateTimeBetween('-80 years', '-18 years')->format('Y-m-d'),
                    $faker->address(),
                    ''
                ]);
            }

            // Clear memory periodically
            if ($i % $batchSize == 0) {
                $faker = Faker::create(); // Reset faker to clear internal cache
            }
        }

        fclose($handle);
        $bar->finish();
        $this->newLine();

        $actualRows = $i + floor($i / 10000) * 2 + floor($i / 50000);

        $this->info("CSV file generated: {$csvPath}");
        $this->info("Total rows (including headers and test errors): " . ($actualRows + 1));
        $this->info("File size: " . $this->formatBytes(filesize($csvPath)));

        return 0;
    }

    private function formatBytes($size, $precision = 2)
    {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
            $size /= 1024;
        }
        return round($size, $precision) . ' ' . $units[$i];
    }
}
