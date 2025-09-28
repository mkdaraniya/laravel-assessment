<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageUploadFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_initialize_upload_endpoint()
    {
        $response = $this->post('/upload/initialize', [
            'filename' => 'test.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 1000000,
            'checksum' => hash('sha256', 'test-data'),
            'total_chunks' => 5
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['success', 'data' => ['session_id', 'upload_id']]);
        $this->assertDatabaseHas('uploads', [
            'original_filename' => 'test.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 1000000,
            'total_chunks' => 5,
            'status' => 'pending'
        ]);
    }
}
