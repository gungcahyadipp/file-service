<?php

namespace GungCahyadiPP\FileService\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string|null getFile(string $folder, string $fileName)
 * @method static string saveFile(\Symfony\Component\HttpFoundation\File\UploadedFile $file, string $folder, string $fileName)
 * @method static bool deleteFile(string $folder, string $fileName)
 * @method static string|false saveBase64Image(string $base64Image, string $folder, string $fileName)
 * @method static array saveFileComplete(\Symfony\Component\HttpFoundation\File\UploadedFile $file, string $folder, string $fileName, bool $is_compressed = false)
 * @method static bool deleteFileFullPath(string $path)
 * @method static void compressImage(string $pathImage, int $compressionQuality = 70, int $newMaxWidth = 1200, int $newMaxHeight = 1200)
 * @method static array scaleImage(int $x, int $y, int $cx, int $cy)
 */
class FileService extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'file-service';
    }
}