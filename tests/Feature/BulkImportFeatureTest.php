<?php

namespace Tests\Feature;

use App\Models\ImportLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BulkImportFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
    }

    public function test_bulk_import_endpoint_queues_job()
    {
        $csvContent = "name,email,phone,date_of_birth,address\n";
        $csvContent .= "John Doe,john@example.com,1234567890,1990-01-01,123 Main St\n";
        $file = UploadedFile::fake()->createWithContent('test.csv', $csvContent);

        $response = $this->post('/import/users', ['csv_file' => $file]);

        $response->assertStatus(200)
                 ->assertJson(['success' => true, 'data' => ['queued' => true]]);
        $this->assertDatabaseHas('import_logs', [
            'type' => 'users',
            'filename' => 'test.csv',
            'status' => 'pending'
        ]);
        Queue::assertPushed(\App\Jobs\ProcessBulkImport::class);
    }
}
