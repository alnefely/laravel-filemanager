<?php

/*
|--------------------------------------------------------------------------
| Documentation for this config :
|--------------------------------------------------------------------------
| online  => https://github.com/alnefely/laravel-filemanager/blob/master/docs/config.md
| offline => vendor/alnefely/laravel-filemanager/docs/config.md
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Routing
    |--------------------------------------------------------------------------
     */

    'use_package_routes'       => true,

    // Show the demo page at /{url_prefix}/demo. Defaults to the value of APP_DEBUG.
    // 'enable_demo'              => false,

    //Middlewares to be applied to default routes when use_package_routes is true
    'middlewares'              => ['web','auth'],

    //The url prefix to this package.
    'url_prefix'               => 'filemanager',

    /*
    |--------------------------------------------------------------------------
    | Shared folder / Private folder
    |--------------------------------------------------------------------------
    |
    | If both options are set to false, then shared folder will be activated.
    |
     */

    'allow_private_folder'     => true,

    // Flexible way to customize client folders accessibility
    // If you want to customize client folders, run
    // php artisan vendor:publish --tag=lfm_handler
    // Then rewrite the userField function in App\Handlers\LfmConfigHandler
    // And set 'private_folder_name' to App\Handlers\LfmConfigHandler::class
    // Ex: The private folder of user will be named as the user id.
    'private_folder_name'      => UniSharp\LaravelFilemanager\Handlers\ConfigHandler::class,

    'allow_shared_folder'      => true,

    'shared_folder_name'       => 'shares',

    /*
    |--------------------------------------------------------------------------
    | Folder Names
    |--------------------------------------------------------------------------
     */

    'folder_categories'        => [
        'file'  => [
            'folder_name'  => 'files',
            'startup_view' => 'list',
            'max_size'     => 50000, // size in KB
            'thumb' => true,
            'thumb_width' => 200,
            'thumb_height' => 200,
            'valid_mime'   => [
                'image/jpeg',
                'image/pjpeg',
                'image/png',
                'image/gif',
                'application/pdf',
                'text/plain',
            ],
        ],
        'image' => [
            'folder_name'  => 'photos',
            'startup_view' => 'grid',
            'max_size'     => 50000, // size in KB
            'thumb' => true,
            'thumb_width' => 200,
            'thumb_height' => 200,
            'valid_mime'   => [
                'image/jpeg',
                'image/pjpeg',
                'image/png',
                'image/gif',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
     */

    'paginator' => [
        'perPage' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Upload / Validation
    |--------------------------------------------------------------------------
     */

    'disk'                     => 'public',

    'temporary_url_duration'   => 30,

    's3_acls_disabled'         => false,

    'rename_file'              => false,

    'rename_duplicates'        => false,

    'alphanumeric_filename'    => false,

    'alphanumeric_directory'   => false,

    // When creating folder or renaming folder/file, automatically convert to alphanumeric instead of error
    'convert_to_alphanumeric'  => false,

    'should_validate_size'     => false,

    'should_validate_mime'     => true,

    // behavior on files with identical name
    // setting it to true cause old file replace with new one
    // setting it to false show `error-file-exist` error and stop upload
    'over_write_on_duplicate'  => false,

    // mimetypes of executables to prevent from uploading
    // SVG files can contain JavaScript, so they are blocked by default.
    'disallowed_mimetypes' => ['text/x-php', 'text/html', 'image/svg+xml'],

    // extensions of executables to prevent from uploading
    'disallowed_extensions' => ['php', 'html', 'svg', 'svgz'],

    // If true, the file extension must match the detected file type
    // (for example a PNG file must be named .png), so a file cannot be
    // uploaded under a misleading extension.
    'should_validate_extension_matches_mime' => true,

    // Item Columns
    'item_columns' => ['name', 'url', 'time', 'size', 'icon', 'is_file', 'is_image', 'thumb_url'],

    // Output files in reverse
    'is_reverse_view' => false,

    // Largest width or height (in pixels) allowed when cropping or resizing.
    // Protects the server from requests that would use all of its memory.
    'max_image_dimension' => 10000,

    // Largest image, in pixels (width × height), that will be read for
    // thumbnails, optimization, cropping or resizing. Bigger image uploads
    // are refused. 50 million pixels is about 8660 × 5770.
    'max_image_pixels' => 50000000,

    /*
    |--------------------------------------------------------------------------
    | Image Optimization
    |--------------------------------------------------------------------------
     */

    // If true, supported images will be re-encoded during upload.
    // Set format to convert uploads, for example "webp", "avif", "jpg", or "png".
    // Also accepts "gif", "bmp", "tiff", "jp2", and "heic" when supported by the image driver.
    // GD WebP/AVIF output requires PHP's imagewebp()/imageavif() functions.
    // quality is only applied to jpeg, webp, and avif outputs and is clamped to 0..100.
    // progressive only affects jpeg output.
    // keep_original_when_larger: if the optimized file is not smaller than the original,
    // the original is kept as uploaded, even when a different format is configured.
    'optimize_uploaded_images' => [
        'enabled' => false,
        'format' => null,
        'quality' => 85,
        'max_width' => null,
        'max_height' => null,
        'progressive' => true,
        'keep_original_when_larger' => true,
        'mimetypes' => [
            'image/jpeg',
            'image/pjpeg',
            'image/png',
            'image/webp',
            'image/avif',
            'image/bmp',
            'image/tiff',
            'image/jp2',
            'image/heic',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Thumbnail
    |--------------------------------------------------------------------------
     */

    // If true, image thumbnails would be created during upload
    'should_create_thumbnails' => true,

    'thumb_folder_name'        => 'thumbs',

    // Create thumbnails automatically only for listed types. Other images
    // are shown in the list with their own URL.
    'raster_mimetypes'         => [
        'image/jpeg',
        'image/pjpeg',
        'image/png',
        'image/webp',
    ],

    'thumb_img_width'          => 200, // px

    'thumb_img_height'         => 200, // px

    /*
    |--------------------------------------------------------------------------
    | File Extension Information
    |--------------------------------------------------------------------------
     */

    'file_type_array'          => [
        'pdf'  => 'Adobe Acrobat',
        'doc'  => 'Microsoft Word',
        'docx' => 'Microsoft Word',
        'xls'  => 'Microsoft Excel',
        'xlsx' => 'Microsoft Excel',
        'zip'  => 'Archive',
        'gif'  => 'GIF Image',
        'jpg'  => 'JPEG Image',
        'jpeg' => 'JPEG Image',
        'png'  => 'PNG Image',
        'ppt'  => 'Microsoft PowerPoint',
        'pptx' => 'Microsoft PowerPoint',
    ],

    /*
    |--------------------------------------------------------------------------
    | php.ini override
    |--------------------------------------------------------------------------
    |
    | These values override your php.ini settings before uploading files
    | Set these to false to ignore them and keep your php.ini settings
    |
    | Please note that the 'upload_max_filesize' & 'post_max_size'
    | directives are not supported.
     */
    'php_ini_overrides'        => [
        'memory_limit' => '256M',
    ],

    'intervention_driver' => 'gd', // options: gd, imagick
];
