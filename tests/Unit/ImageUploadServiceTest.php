<?php

namespace Tests\Unit;

use App\Models\Upload;
use App\Services\ImageUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageUploadServiceTest extends TestCase
{
    use RefreshDatabase;

    private ImageUploadService $uploadService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->uploadService = new ImageUploadService();
        Storage::fake('local');
    }

    public function test_initialize_upload_creates_upload_record()
    {
        $upload = $this->uploadService->initializeUpload(
            'test.jpg',
            'image/jpeg',
            1000000,
            'test-checksum',
            5
        );

        $this->assertInstanceOf(Upload::class, $upload);
        $this->assertEquals('test.jpg', $upload->original_filename);
        $this->assertEquals('image/jpeg', $upload->mime_type);
        $this->assertEquals(1000000, $upload->size);
        $this->assertEquals('test-checksum', $upload->checksum);
        $this->assertEquals(5, $upload->total_chunks);
        $this->assertEquals('pending', $upload->status);
    }
}
