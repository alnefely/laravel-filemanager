**The config is in `config/lfm.php`.**

## Routing:

### use\_package\_routes

* type: `boolean`
* default: `true`

Use the package's routes or not. With `false`, register them yourself by calling `\UniSharp\LaravelFilemanager\Lfm::routes()` inside your own route group (see [customization](customization.md#routes)).

Routes that change files (`delete`, `rename`, `newfolder`, `domove`, `cropimage`, `cropnewimage`, `doresize`, `doresizenew`) use `POST` and need the CSRF token.

### middlewares

* type: `array`
* default: `['web', 'auth']`

Middleware for the package routes (when `use_package_routes` is `true`). Add your own to limit who can manage files, for example `['web', 'auth', 'can:manage-files']`.

### url\_prefix

* type: `string`
* default: `'filemanager'`

The address of the file manager: `/filemanager`. Use the same address in your editor settings.

### enable\_demo

* type: `boolean`
* default: value of `app.debug`

Register the demo page at `/{url_prefix}/demo`. Keep it off in production.


## Multi-User Mode:

### allow\_private\_folder

* type: `boolean`
* default: `true`

Only the owner(each signed-in user) of the private can upload and manage files within. Set to `false` to turn this feature off.

### private\_folder\_name

* type: `string` (class name or user attribute) or `callable`
* default: `UniSharp\LaravelFilemanager\Handlers\ConfigHandler::class` (the user id)

Each user's private folder is named by this config. It can be:

* a handler class with a `userField()` method (the default handler returns the user id),
* the name of a user attribute, for example `'email'`,
* a callable that returns the name.

To name the folders another way:

1. Run `php artisan vendor:publish --tag=lfm_handler`. This creates `app/Handlers/LfmConfigHandler.php`.
2. Change the `userField` function in `App\Handlers\LfmConfigHandler` so it returns the folder name.
3. Set this config to `App\Handlers\LfmConfigHandler::class`.

The name must not contain `/`, `\`, `..` or be empty.

### allow\_shared\_folder

* type: `boolean`
* default: `true`

### shared\_folder\_name

* type: `string`
* default: `"shares"`

The name of the folder that all users share. All users can upload and manage files in it. Set `allow_shared_folder` to `false` to turn it off.


## Folder Categories

### folder\_categories

* type: `array` (nested)
* default: 

```
'folder_categories' => [
    'file'  => [
        'folder_name'  => 'files',
        'startup_view' => 'list',
        'max_size'     => 50000, // size in KB
        'thumb'        => true,
        'thumb_width'  => 200,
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
        'thumb'        => true,
        'thumb_width'  => 200,
        'thumb_height' => 200,
        'valid_mime'   => [
            'image/jpeg',
            'image/pjpeg',
            'image/png',
            'image/gif',
        ],
    ],
],
```

The default config creates two folder categories, `file` and `image`, each operates independently. Files uploaded by users will be placed under one of these folder categories, depend on which is configured with your WYSIWYG editor or stand-alone upload button.

Detail options are explained here: 

* `folder_name`: The folder name of the category. For example, if `folder_name` is set to `files2` then: 
  * directory path of the private folder will be: `/<path-to-laravel>/storage/app/public/files2/<user-id>/`
  * directory path of the shared folder will be: `/<path-to-laravel>/storage/app/public/files2/shares/`
* `startup_view`: The default display mode. Available options: `list` & `grid`.
* `max_size`: The maximum size(in KB) of of a single file to be uploaded.
* `valid_mime`: Only files with mime types listed here are allowed to be uploaded. See the [list of common MIME types](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/MIME_types/Common_types).
* `thumb`, `thumb_width`, `thumb_height`: this category's own thumbnail size. Both default categories set `'thumb' => true, 'thumb_width' => 200, 'thumb_height' => 200`. Remove them to use `thumb_img_width` and `thumb_img_height`.
* `allow_private_folder`, `allow_shared_folder` (optional): override the global settings of the same name for this category.

## Pagination:

### paginator

* type: `array`
* default: 

```
'paginator' => [
    'perPage' => 30,
],
```


## Upload / Validation:

### disk

* type: `string`
* default: `public`

Disk name of Laravel File System. All files are placed in here. Choose one of the `disks` section in `config/filesystems.php`.

### temporary\_url\_duration

* type: `int`
* default: `30`

Duration of AWS S3 temporary urls, in minutes.

### s3\_acls\_disabled

* type: `boolean`
* default: `false`

Enable to support AWS S3 “Bucket owner enforced” (ACL-disabled) buckets.

### rename\_file

* type: `boolean`
* default: `false`

If set to `true`, the uploaded file will be renamed using `uniqid()`.

### rename\_duplicates

* type: `boolean`
* default: `false`

If `true`, an upload with the name of an existing file gets a number instead of an error: `photo (1).jpg`, or `photo_1.jpg` with `alphanumeric_filename`.

### alphanumeric\_filename

* type: `boolean`
* default: `false`

If set to `true`, uploaded file names are converted to letters, digits and dashes (`My Photo.jpg` → `my-photo.jpg`). Renaming a file to a name with other characters is refused, unless `convert_to_alphanumeric` is on.

### alphanumeric\_directory

* type: `boolean`
* default: `false`

If set to `true`, non-alphanumeric folder name will be rejected.

### convert\_to\_alphanumeric

* type: `boolean`
* default: `false`

With `alphanumeric_filename` / `alphanumeric_directory`, convert names to letters, digits and dashes (`My Photo` → `my-photo`) instead of refusing them.

### should\_validate\_size

* type: `boolean`
* default: `false`

If set to `true`, the size of uploading file will be verified.

### should\_validate\_mime

* type: `boolean`
* default: `true`

If set to `true`, the mime type of uploading file will be verified.

### over\_write\_on\_duplicate

* type: `boolean`
* default: `false`

Define behavior on files with identical name. Setting it to `true` cause old file replace with new one. Setting it to `false` show `error-file-exist` error and abort the upload process.

### should\_validate\_extension\_matches\_mime

* type: `boolean`
* default: `true` (also applies when the key is missing from a published config, because the package merges its own defaults)

The file extension must be one of the extensions known for the detected file type, so a PHP or HTML file cannot be uploaded as `.jpg`.

### disallowed\_mimetypes / disallowed\_extensions

* type: `array`
* default: `['text/x-php', 'text/html', 'image/svg+xml']` / `['php', 'html', 'svg', 'svgz']`

SVG files can contain JavaScript that runs when the file is opened, so they are blocked by default. Remove them from both lists only if every SVG upload is trusted.

### max\_image\_dimension

* type: `int`
* default: `10000`

Largest width or height, in pixels, accepted when cropping or resizing. Protects the server from requests that would use all of its memory.

### max\_image\_pixels

* type: `int`
* default: `50000000`

Largest image, in pixels (width × height), that is read for thumbnails, optimization, cropping or resizing. A small file can hold a huge image (for example 20000 × 20000 pixels) that needs gigabytes of memory to read, so:

* image uploads over the limit are refused,
* crop and resize results over the limit are refused.

50 million pixels is about 8660 × 5770, enough for photos from current phones and cameras. Set to `0` to turn the check off.

### item\_columns

* type: `array`
* default: `['name', 'url', 'time', 'icon', 'is_file', 'is_image', 'thumb_url']`

The details sent to the browser for each item. The interface needs all the default columns.

### is\_reverse\_view

* type: `boolean`
* default: `false`

Show items in reverse order.

## Image Optimization

### optimize\_uploaded\_images

* type: `array`
* default:

```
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
```

When `enabled` is `true`, supported uploaded images are re-encoded after the original upload succeeds.

By default `format` is `null`, so the original image format is kept. Set `format` to an output format such as `jpg`, `png`, `webp`, or `avif` to convert supported uploads. Converted files use the matching extension, for example `photo.jpg` becomes `photo.webp` when `format` is `webp`.

Driver-dependent formats such as `gif`, `bmp`, `tiff`, `jp2`, and `heic` are also accepted. If the configured GD or Imagick driver cannot encode the selected format, the original upload is kept.

When the GD driver is used, WebP output requires PHP's `imagewebp()` function and AVIF output requires PHP's `imageavif()` function. If the installed GD extension does not provide the required encoder, the upload is kept unchanged and the reason is logged.

GIF uploads are not included in the default `mimetypes` list because re-encoding animated GIFs can change animation behavior depending on the driver. Add `image/gif` explicitly if that trade-off is acceptable for your application.

`max_width` and `max_height` can be used to scale large uploads down while keeping the aspect ratio. Set both to `null` to keep the uploaded dimensions.

`quality` is used for lossy output formats only: `jpg`, `webp`, and `avif`. The value is clamped to the `0..100` range, and non-numeric values fall back to `85`.

`progressive` only affects JPEG output. Other formats ignore it.

If optimization fails, the original upload is kept. If `keep_original_when_larger` is enabled, the optimized image only replaces the upload when it is smaller than the original. If conversion would overwrite an existing filename, the original upload is kept.

Example verification scenarios:

1. Keep JPEG format, resize large uploads, and use a lower quality setting:

```
'optimize_uploaded_images' => [
    'enabled' => true,
    'format' => null,
    'quality' => 75,
    'max_width' => 1600,
    'max_height' => 1600,
    'progressive' => true,
],
```

Upload a large `.jpg`. Expected result: the stored file stays `.jpg`, dimensions are scaled down to fit within `1600x1600`, and the JPEG is re-encoded with quality `75`.

2. Convert screenshots to WebP:

```
'optimize_uploaded_images' => [
    'enabled' => true,
    'format' => 'webp',
    'quality' => 80,
    'mimetypes' => ['image/png', 'image/jpeg', 'image/pjpeg'],
],
```

Upload a `.png` or `.jpg`. Expected result: the stored file becomes `.webp`. `quality` is applied to the WebP output.

3. Re-encode PNG without format conversion:

```
'optimize_uploaded_images' => [
    'enabled' => true,
    'format' => 'png',
    'quality' => 30,
],
```

Upload a `.png`. Expected result: the stored file stays `.png`. The `quality` setting does not change the code path here, because PNG uses the driver default encode options in this implementation.

## Thumbnail

### should\_create\_thumbnails

* type: `boolean`
* default: `true`

If set to `true`, thumbnails will be created for faster loading.

### thumb\_folder\_name

* type: `string`
* default: `thumbs`

Folder name to place thumbnails.

### raster\_mimetypes

* type: `array`
* default:

```
'raster_mimetypes' => [
    'image/jpeg',
    'image/pjpeg',
    'image/png',
    'image/webp',
],
```

Thumbnails are made only for the listed types. Other images (GIF, BMP, ...) are shown in the list with their own URL.

### thumb_img_width

* type: `int`
* default: `200`

Thumbnail images width (in px).

### thumb_img_height

* type: `int`
* default: `200`

Thumbnail images height (in px).



## File Extension Information

### file\_type\_array

* type: `array`
* default:

```
'file_type_array' => [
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
```

Gives description for listed file extensions.

## php.ini override

### php\_ini\_overrides

* type: `array` or `boolean`
* default:


```
'php_ini_overrides' => [
    'memory_limit' => '256M',
],
```

These values override your php.ini settings before uploading files. Set these to false to ignore them and keep your php.ini settings

⚠️ **Caveats**

The php\_ini\_overrides are applied on every request the filemanager does and are reset once the script has finished executing.
This has one drawback: any ini settings that you might want to change that apply to the request itself will not work.

For example, overriding these settings will not work:
* upload\_max\_filesize
* post\_max\_size

**Why this is expected behaviour:**
upload\_max\_filesize and post\_max\_size will get set but uploaded files are already passed to your PHP script before the settings are changed.

## Image driver

### intervention\_driver

* type: `string`
* default: `'gd'`

The Intervention Image driver: `gd` or `imagick`. The PHP extension of that name must be installed.
