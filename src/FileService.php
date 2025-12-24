<?php

namespace GungCahyadiPP\FileService;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Illuminate\Support\Str;

class FileService
{
    private $disk;

    public function __construct($disk = null)
    {
        $this->disk = $disk ?? config('filesystems.default');
    }

    /**
     * Get file URL from storage
     *
     * @param string $folder
     * @param string $fileName
     * @return string|null
     */
    public function getFile(string $folder, string $fileName): ?string
    {
        if ($this->disk === 's3') {
            $path = "filemanager/{$folder}/{$fileName}";
        } else {
            $path = "{$folder}/{$fileName}";
        }
        
        /** @var \Illuminate\Contracts\Filesystem\Filesystem|\Illuminate\Contracts\Filesystem\Cloud $storage */
        $storage = Storage::disk($this->disk);
        return $storage->exists($path) ? $storage->url($path) : null;
    }

    /**
     * Save file to storage
     *
     * @param UploadedFile $file
     * @param string $folder
     * @param string $fileName
     * @return string
     */
    public function saveFile(UploadedFile $file, string $folder, string $fileName): string
    {
        $fileName = Str::slug($fileName) . '-' . Str::random(3) . '.' . $file->getClientOriginalExtension();
        
        if ($this->disk === 's3') {
            $path = "filemanager/{$folder}/{$fileName}";
        } else {
            $path = "{$folder}/{$fileName}";
        }
        
        $storage = Storage::disk($this->disk);
        $storage->put($path, file_get_contents($file));
        $storage->setVisibility($path, 'public');
        
        return $fileName;
    }

    /**
     * Delete file from storage
     *
     * @param string $folder
     * @param string $fileName
     * @return bool
     */
    public function deleteFile(string $folder, string $fileName): bool
    {
        if ($this->disk === 's3') {
            $path = "filemanager/{$folder}/{$fileName}";
        } else {
            $path = "{$folder}/{$fileName}";
        }
        
        return Storage::disk($this->disk)->delete($path);
    }

    /**
     * Save Base64 image to storage
     *
     * @param string $base64Image
     * @param string $folder
     * @param string $fileName
     * @return string|false
     */
    public function saveBase64Image(string $base64Image, string $folder, string $fileName)
    {
        try {
            // Check if Base64 string is valid
            if (!preg_match('#^data:image/(\w+);base64,#i', $base64Image, $matches)) {
                Log::error('Invalid Base64 format.');
                return false;
            }

            // Get extension from Base64
            $extension = strtolower($matches[1]); // Extensions: png, jpeg, jpg, webp, etc.

            // Clean Base64 before decode
            $base64Image = preg_replace('#^data:image/\w+;base64,#i', '', $base64Image);
            $base64Image = str_replace(' ', '+', $base64Image); // Sometimes spaces corrupt the data

            // Decode Base64
            $imageData = base64_decode($base64Image);
            if ($imageData === false) {
                Log::error('Failed to decode Base64.');
                return false;
            }

            // Check if decoded result is a valid image
            $imageInfo = @getimagesizefromstring($imageData);
            if ($imageInfo === false) {
                Log::error('Decoded file is not a valid image.');
                return false;
            }

            // Generate file name
            $fileName = Str::slug($fileName) . '-' . Str::random(3) . '.' . $extension;

            // Storage path
            if ($this->disk === 's3') {
                $filePath = "filemanager/{$folder}/{$fileName}";
            } else {
                $filePath = "{$folder}/{$fileName}";
            }

            // Save image to storage
            Storage::disk($this->disk)->put($filePath, $imageData);

            return $fileName;
        } catch (\Exception $e) {
            Log::error('Failed to save image: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Save file with complete information and optional compression
     *
     * @param UploadedFile $file
     * @param string $folder
     * @param string $fileName
     * @param bool $is_compressed
     * @return array
     */
    public function saveFileComplete(UploadedFile $file, string $folder, string $fileName, bool $is_compressed = false): array
    {
        $sluggedName = Str::slug(pathinfo($fileName, PATHINFO_FILENAME));
        $randomStr = Str::random(4);
        $extension = strtolower($file->getClientOriginalExtension());
        $finalFileName = "{$sluggedName}-{$randomStr}.{$extension}";
        
        if ($this->disk === 's3') {
            $path = "filemanager/{$folder}/{$finalFileName}";
        } else {
            $path = "{$folder}/{$finalFileName}";
        }

        $storage = Storage::disk($this->disk);

        if (
            $is_compressed &&
            in_array($extension, ['jpg', 'jpeg', 'png', 'webp']) &&
            class_exists('Imagick')
        ) {
            // Save file to temp path
            $tempDir = storage_path('app/temp');
            if (!is_dir($tempDir)) mkdir($tempDir, 0775, true);

            $tempPath = "{$tempDir}/{$finalFileName}";
            $file->move($tempDir, $finalFileName);

            // Compress image using Imagick
            $this->compressImage($tempPath, 70, 1200, 1200);

            // Get compressed result and upload to storage
            $storage->put($path, file_get_contents($tempPath));
            $storage->setVisibility($path, 'public');

            $size = filesize($tempPath);
            $mimeType = mime_content_type($tempPath);

            // Delete temporary file
            if (file_exists($tempPath)) unlink($tempPath);
        } else {
            // Save directly without compression
            $storage->put($path, file_get_contents($file));
            $storage->setVisibility($path, 'public');

            $size = $file->getSize();
            $mimeType = $file->getClientMimeType();
        }

        /** @var \Illuminate\Contracts\Filesystem\Filesystem|\Illuminate\Contracts\Filesystem\Cloud $storage */
        return [
            'title'     => $fileName,
            'name'      => $finalFileName,
            'path'      => $path,
            'size'      => $size,
            'mime_type' => $mimeType,
            'ext'       => $extension,
            'disk'      => $this->disk,
            'url'       => $storage->url($path),
        ];
    }

    /**
     * Delete file by full path
     *
     * @param string $path
     * @return bool
     */
    public function deleteFileFullPath(string $path): bool
    {
        try {
            $storage = Storage::disk($this->disk);
            if ($storage->exists($path)) {
                return $storage->delete($path);
            }
            return false;
        } catch (\Exception $e) {
            Log::error('Failed to delete file: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Compress image using Imagick
     *
     * @param string $pathImage
     * @param int $compressionQuality
     * @param int $newMaxWidth
     * @param int $newMaxHeight
     * @return void
     */
    public function compressImage(string $pathImage, int $compressionQuality = 70, int $newMaxWidth = 1200, int $newMaxHeight = 1200): void
    {
        $imagick = new \Imagick($pathImage);

        list($newX, $newY) = $this->scaleImage(
            $imagick->getImageWidth(),
            $imagick->getImageHeight(),
            $newMaxWidth,
            $newMaxHeight
        );

        $imagick->resizeImage($newX, $newY, \Imagick::FILTER_LANCZOS, 1);
        $imagick->setImageCompressionQuality($compressionQuality);
        $imagick->stripImage();
        $imagick->writeImage($pathImage);
    }

    /**
     * Scale image dimensions proportionally
     *
     * @param int $x
     * @param int $y
     * @param int $cx
     * @param int $cy
     * @return array
     */
    public function scaleImage(int $x, int $y, int $cx, int $cy): array
    {
        list($nx, $ny) = [$x, $y];
        if ($x >= $cx || $y >= $cy) {
            $rx = $cx / $x;
            $ry = $cy / $y;
            $r = min($rx, $ry);
            $nx = intval($x * $r);
            $ny = intval($y * $r);
        }
        return [$nx, $ny];
    }
}