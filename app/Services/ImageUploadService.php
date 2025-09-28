<?php

namespace App\Services;

use App\Models\Upload;
use App\Models\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Intervention\Image\ImageManagerStatic as ImageManager;

class ImageUploadService
{
    private array $variants = [256, 512, 1024];

    public function initializeUpload(string $filename, string $mimeType, int $size, string $checksum, int $totalChunks): Upload
    {
        Log::info('initializeUpload');
        $existing = Upload::where('checksum', $checksum)
            ->where('status', 'completed')
            ->first();

        if ($existing) {
            return $existing;
        }

        $sessionId = uniqid('upload_', true);

        return Upload::create([
            'filename' => $this->generateFilename($filename),
            'original_filename' => $filename,
            'mime_type' => $mimeType,
            'size' => $size,
            'checksum' => $checksum,
            'upload_session_id' => $sessionId,
            'total_chunks' => $totalChunks,
            'status' => 'pending'
        ]);
    }

    public function uploadChunk(string $sessionId, int $chunkNumber, string $chunkData): bool
    {
        Log::info('uploadChunk');
        $upload = Upload::where('upload_session_id', $sessionId)->first();

        if (!$upload) {
            throw new \Exception('Upload session not found');
        }

        $chunkPath = $this->getChunkPath($sessionId, $chunkNumber);

        // Ensure chunk directory exists
        $chunkDir = dirname($chunkPath);
        if (!Storage::disk('local')->exists($chunkDir)) {
            Storage::disk('local')->makeDirectory($chunkDir);
        }

        // Store chunk
        Storage::disk('local')->put($chunkPath, base64_decode($chunkData));

        // Update uploaded chunks count atomically
        $upload->increment('uploaded_chunks');

        return true;
    }

    public function completeUpload(string $sessionId): Upload
    {
        Log::info('completeUpload');
        $upload = Upload::where('upload_session_id', $sessionId)->lockForUpdate()->first();

        if (!$upload) {
            throw new \Exception('Upload session not found');
        }

        if (!$upload->isCompleted()) {
            throw new \Exception('Not all chunks uploaded');
        }

        if ($upload->status === 'completed') {
            return $upload;
        }

        $upload->update(['status' => 'processing']);

        try {
            $finalPath = $this->combineChunks($upload);

            // Verify checksum
            $fileChecksum = hash_file('sha256', Storage::disk('local')->path($finalPath));
            if ($fileChecksum !== $upload->checksum) {
                throw new \Exception('Checksum mismatch');
            }

            // Generate image variants
            $this->generateImageVariants($upload, $finalPath);

            // Clean up chunks
            $this->cleanupChunks($sessionId);

            $upload->update(['status' => 'completed']);

            return $upload;
        } catch (\Exception $e) {
            $upload->update(['status' => 'failed']);
            Log::error('Upload completion failed: ' . $e->getMessage());
            throw $e;
        }
    }

    private function combineChunks(Upload $upload): string
    {
        $finalPath = 'uploads/' . $upload->filename;
        $finalFullPath = Storage::disk('local')->path($finalPath);

        // Check directory exists
        $uploadDir = dirname($finalFullPath);
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $outputHandle = fopen($finalFullPath, 'wb');
        if (!$outputHandle) {
            throw new \Exception('Cannot create output file');
        }

        for ($i = 1; $i <= $upload->total_chunks; $i++) {
            $chunkPath = $this->getChunkPath($upload->upload_session_id, $i);
            $chunkFullPath = Storage::disk('local')->path($chunkPath);

            if (!file_exists($chunkFullPath)) {
                fclose($outputHandle);
                throw new \Exception("Chunk {$i} not found");
            }

            $chunkHandle = fopen($chunkFullPath, 'rb');
            if (!$chunkHandle) {
                fclose($outputHandle);
                throw new \Exception("Cannot read chunk {$i}");
            }

            stream_copy_to_stream($chunkHandle, $outputHandle);
            fclose($chunkHandle);
        }

        fclose($outputHandle);

        return $finalPath;
    }

    private function generateImageVariants(Upload $upload, string $originalPath): void
    {
        $originalFullPath = Storage::disk('local')->path($originalPath);

        // Check if file exists and is readable
        if (!file_exists($originalFullPath) || !is_readable($originalFullPath)) {
            throw new \Exception('Original image file not found or not readable');
        }

        $imageInfo = getimagesize($originalFullPath);
        if ($imageInfo === false) {
            throw new \Exception('File is not a valid image');
        }

        try {
            $image = ImageManager::make($originalFullPath);

            // Store original dimensions
            Image::create([
                'upload_id' => $upload->id,
                'variant' => 'original',
                'path' => $originalPath,
                'width' => $image->width(),
                'height' => $image->height(),
                'size' => filesize($originalFullPath)
            ]);

            // Generate variants
            foreach ($this->variants as $size) {
                $variantPath = $this->generateVariantPath($upload->filename, $size);
                $variantFullPath = Storage::disk('local')->path($variantPath);

                // Check directory exists
                $variantDir = dirname($variantFullPath);
                if (!is_dir($variantDir)) {
                    mkdir($variantDir, 0755, true);
                }

                $resized = clone $image;

                // Calculate dimensions maintaining aspect ratio
                $originalWidth = $image->width();
                $originalHeight = $image->height();

                if ($originalWidth > $originalHeight) {
                    // Landscape
                    $newWidth = min($size, $originalWidth);
                    $newHeight = intval(($originalHeight * $newWidth) / $originalWidth);
                } else {
                    // Portrait or square
                    $newHeight = min($size, $originalHeight);
                    $newWidth = intval(($originalWidth * $newHeight) / $originalHeight);
                }

                $resized->resize($newWidth, $newHeight, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });

                $resized->save($variantFullPath, 85); // 85% quality for image

                Image::create([
                    'upload_id' => $upload->id,
                    'variant' => (string)$size,
                    'path' => $variantPath,
                    'width' => $resized->width(),
                    'height' => $resized->height(),
                    'size' => filesize($variantFullPath)
                ]);

                // Clean up memory
                $resized->destroy();
            }

            // Clean up original image memory
            $image->destroy();
        } catch (\Exception $e) {
            Log::error('Image variant generation failed: ' . $e->getMessage(), [
                'upload_id' => $upload->id,
                'original_path' => $originalFullPath
            ]);
            throw new \Exception('Failed to generate image variants: ' . $e->getMessage());
        }
    }

    private function cleanupChunks(string $sessionId): void
    {
        $chunkDir = "chunks/{$sessionId}";
        Storage::disk('local')->deleteDirectory($chunkDir);
    }

    private function getChunkPath(string $sessionId, int $chunkNumber): string
    {
        return "chunks/{$sessionId}/chunk_{$chunkNumber}";
    }

    private function generateFilename(string $originalFilename): string
    {
        $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
        return uniqid() . '_' . time() . '.' . $extension;
    }

    private function generateVariantPath(string $filename, int $size): string
    {
        $pathInfo = pathinfo($filename);
        return "uploads/{$size}/" . $pathInfo['filename'] . '.' . $pathInfo['extension'];
    }

    public function getUploadStatus(string $sessionId): ?array
    {
        $upload = Upload::where('upload_session_id', $sessionId)->first();

        if (!$upload) {
            return null;
        }

        return [
            'session_id' => $sessionId,
            'status' => $upload->status,
            'uploaded_chunks' => $upload->uploaded_chunks,
            'total_chunks' => $upload->total_chunks,
            'progress' => round(($upload->uploaded_chunks / $upload->total_chunks) * 100, 2)
        ];
    }
}
