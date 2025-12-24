<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Storage Disk
    |--------------------------------------------------------------------------
    |
    | The default storage disk to use for file operations.
    | If not specified, it will use the default filesystem disk.
    |
    */
    'default_disk' => env('FILE_SERVICE_DEFAULT_DISK', null),

    /*
    |--------------------------------------------------------------------------
    | File Path Structure
    |--------------------------------------------------------------------------
    |
    | Configuration for how file paths are structured for different disks.
    |
    */
    'path_structure' => [
        's3' => [
            'prefix' => 'filemanager',
        ],
        'local' => [
            'prefix' => '',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Image Compression Settings
    |--------------------------------------------------------------------------
    |
    | Default settings for image compression when using the saveFileComplete
    | method with compression enabled.
    |
    */
    'compression' => [
        'quality' => env('FILE_SERVICE_COMPRESSION_QUALITY', 70),
        'max_width' => env('FILE_SERVICE_MAX_WIDTH', 1200),
        'max_height' => env('FILE_SERVICE_MAX_HEIGHT', 1200),
        'supported_formats' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

    /*
    |--------------------------------------------------------------------------
    | File Naming
    |--------------------------------------------------------------------------
    |
    | Configuration for how files are named when saved.
    |
    */
    'naming' => [
        'random_length' => 4,
        'use_slug' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Temporary Directory
    |--------------------------------------------------------------------------
    |
    | Directory used for temporary file operations during compression.
    |
    */
    'temp_directory' => storage_path('app/temp'),
];