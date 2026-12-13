<p align="center"><img src="docs/images/logo_vertical_colored.png" width="200" alt="Laravel Filemanager"></p>

<p align="center">
  <b>English</b> · <a href="README.ar.md">العربية</a>
</p>

# Laravel Filemanager

A file and image manager for Laravel. Users upload, browse, rename, move, crop, resize and delete files, then pick one (or several) to use in a WYSIWYG editor, a form field or your own JavaScript.

This repository is a maintained fork of [UniSharp/laravel-filemanager](https://github.com/UniSharp/laravel-filemanager). It keeps the same package name, namespace and API, and adds security fixes, a redesigned responsive interface and fuller documentation.

![Desktop view](docs/images/screenshot-desktop.jpg)

<p align="center">
  <img src="docs/images/screenshot-phone.jpg" width="260" alt="Phone view">
  &nbsp;
  <img src="docs/images/screenshot-rtl.jpg" width="520" alt="Arabic (right-to-left) view">
</p>

## Contents

1. [Features](#features)
2. [Requirements](#requirements)
3. [Installation](#installation)
4. [Routes and access control](#routes-and-access-control)
5. [Using it in your app](#using-it-in-your-app)
6. [Configuration reference](#configuration-reference)
7. [Private and shared folders](#private-and-shared-folders)
8. [Events](#events)
9. [Customization](#customization)
10. [Security](#security)
11. [Upgrading](#upgrading)
12. [Development](#development)
13. [Troubleshooting](#troubleshooting)
14. [Credits and license](#credits-and-license)

## Features

* Upload by drag and drop or file picker, with size, type and extension checks.
* Two independent categories, files and images, each in its own folder.
* Private folder per user and a shared folder for everyone.
* Crop, resize and optional optimization of uploaded images (GD or Imagick).
* Grid and list views, live search, sorting by name or date, pagination and lazy-loaded thumbnails.
* Multiple selection with a bottom action tray (preview, download, move, delete, confirm).
* Keyboard shortcuts: `Space` select, `Enter` confirm, `Delete` delete, `Escape` clear.
* Works on phones, tablets and desktops; folder tree becomes a drawer on small screens.
* Right-to-left layout for Arabic, Hebrew, Persian and Urdu.
* Works with any Laravel filesystem disk (local, S3, …).
* Integrates with CKEditor, TinyMCE, Summernote, a standalone button, or an iframe.
* Events before and after every change, for logging, syncing or custom rules.
* 35 languages included.

## Requirements

| Requirement | Version / note |
| --- | --- |
| PHP | 8.1 or newer |
| Laravel | 6 to 13 |
| PHP extensions | `fileinfo`, `exif`, and `gd` **or** `imagick` |
| intervention/image | 3.11.3 or newer, below 5 (installed automatically) |

## Installation

### 1. Install the package

The package is installed straight from this GitHub repository (it is not on Packagist). Add the repository to your app's `composer.json`:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/alnefely/laravel-filemanager" }
]
```

or let Composer add it for you:

```bash
composer config repositories.laravel-filemanager vcs https://github.com/alnefely/laravel-filemanager
```

Then require it:

```bash
composer require alnefely/laravel-filemanager:^3.0
```

Check that it came from this repository:

```bash
composer show alnefely/laravel-filemanager   # "source" should point to github.com/alnefely
```

Notes:

* `^3.0` installs the latest 3.x release (tags such as `v3.0.0`). Use `dev-master` only if you want unreleased changes.
* The package declares that it replaces `unisharp/laravel-filemanager`, so the original package can't be installed next to it. If your app already requires `unisharp/laravel-filemanager`, remove it first: `composer remove unisharp/laravel-filemanager`.
* The PHP namespace stays `UniSharp\LaravelFilemanager`, so existing code, config and routes keep working.
* The files are installed in `vendor/alnefely/laravel-filemanager`.

The service provider is registered automatically by package discovery. On very old Laravel versions without discovery, add `UniSharp\LaravelFilemanager\LaravelFilemanagerServiceProvider::class` to `providers` in `config/app.php`.

### 2. Publish the config and assets

```bash
php artisan vendor:publish --tag=lfm_config
php artisan vendor:publish --tag=lfm_public
```

| Tag | What it copies | Where |
| --- | --- | --- |
| `lfm_config` | Config file | `config/lfm.php` |
| `lfm_public` | CSS, JS, images (**required**) | `public/vendor/laravel-filemanager` |
| `lfm_view` | Blade views (optional, to customize) | `resources/views/vendor/laravel-filemanager` |
| `lfm_lang` | Translations (optional) | `resources/lang/vendor/laravel-filemanager` |
| `lfm_handler` | Example private-folder handler (optional) | `app/Handlers/LfmConfigHandler.php` |

> After updating the package, publish the assets again with `--force` so the browser gets the new CSS and JS:
> `php artisan vendor:publish --tag=lfm_public --force`

### 3. Make uploaded files reachable

With the default `public` disk, link storage into `public/`:

```bash
php artisan storage:link
```

Set `APP_URL` in `.env` to the address you open the site with (including the port), otherwise image URLs and thumbnails will point to the wrong host:

```dotenv
APP_URL=http://localhost:8000
```

### 4. Open it

Sign in to your app and open `/filemanager`. The routes require a signed-in user, so the app needs a login page (for example from Laravel Breeze or Jetstream). You should see the file manager. Images go to `storage/app/public/photos/…` and other files to `storage/app/public/files/…`.

## Routes and access control

By default the package registers its own routes:

* prefix: `url_prefix` in the config (default `filemanager`)
* middleware: `middlewares` in the config (default `['web', 'auth']`)

So only signed-in users can open it. To add your own rules (for example only admins), change `middlewares`:

```php
'middlewares' => ['web', 'auth', 'can:manage-files'],
```

### Registering the routes yourself

Set `use_package_routes` to `false` and add a group in `routes/web.php`:

```php
use UniSharp\LaravelFilemanager\Lfm;

Route::group(['prefix' => 'laravel-filemanager', 'middleware' => ['web', 'auth']], function () {
    Lfm::routes();
});
```

All examples below use `/filemanager`. If you change the prefix, change it in your editor settings too.

### Route list

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/` | The file manager page |
| GET | `/jsonitems` | List items in a folder |
| GET | `/folders` | Folder tree |
| GET / POST | `/upload` | Upload files |
| POST | `/newfolder` | Create folder |
| POST | `/rename` | Rename file or folder |
| GET, POST | `/move`, `/domove` | Move dialog / do the move |
| POST | `/delete` | Delete items |
| GET, POST | `/crop`, `/cropimage`, `/cropnewimage` | Crop dialog / crop / crop to a copy |
| GET, POST | `/resize`, `/doresize`, `/doresizenew` | Resize dialog / resize / resize to a copy |
| GET | `/download` | Download a file |
| GET | `/errors` | Configuration problems |
| GET | `/demo` | Integration demo (see `enable_demo`) |

Every route that changes files uses `POST` and needs Laravel's CSRF token. The built-in interface sends it for you.

## Using it in your app

Every integration opens `/filemanager` with a `type` parameter naming a category from `folder_categories`. Singular or plural works (`image`, `Images`); an unknown or missing type uses the `file` category.

A full working page with all options is in [`resources/views/demo.blade.php`](resources/views/demo.blade.php). Turn on `enable_demo` and open `/filemanager/demo` to try it.

### Standalone button (form field)

Fills an input with the chosen file URL and shows a preview.

```html
<div class="input-group">
  <button id="lfm" type="button" data-input="thumbnail" data-preview="holder" class="btn btn-primary">
    Choose
  </button>
  <input id="thumbnail" class="form-control" type="text" name="filepath">
</div>
<div id="holder" style="margin-top:15px;max-height:100px;"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="/vendor/laravel-filemanager/js/stand-alone-button.js"></script>
<script>
  $('#lfm').filemanager('image');                         // or 'file'
  // $('#lfm').filemanager('image', { prefix: '/laravel-filemanager' }); // custom prefix
</script>
```

When several files are chosen, their URLs are joined with commas and one preview is shown per file.

### Plain JavaScript (no jQuery)

```js
function openFilemanager(type, onPick) {
  window.open('/filemanager?type=' + type, 'FileManager', 'width=900,height=600');
  window.SetUrl = function (items) {      // called when the user confirms
    onPick(items);                        // items: [{ url, name, thumb_url, ... }]
  };
}

openFilemanager('Images', function (items) {
  console.log(items.map(i => i.url));
});
```

### CKEditor 4

```html
<textarea id="editor" name="content"></textarea>
<script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
<script>
  CKEDITOR.replace('editor', {
    filebrowserImageBrowseUrl: '/filemanager?type=Images',
    filebrowserImageUploadUrl: '/filemanager/upload?type=Images&_token={{ csrf_token() }}',
    filebrowserBrowseUrl: '/filemanager?type=Files',
    filebrowserUploadUrl: '/filemanager/upload?type=Files&_token={{ csrf_token() }}'
  });
</script>
```

### TinyMCE 5 / 6

```html
<textarea class="my-editor" name="content"></textarea>
<script src="/path-to/tinymce.min.js"></script>
<script>
  tinymce.init({
    selector: 'textarea.my-editor',
    relative_urls: false,
    plugins: 'image link media',
    toolbar: 'undo redo | bold italic | link image media',
    file_picker_callback: function (callback, value, meta) {
      var url = '/filemanager?editor=' + meta.fieldname
              + '&type=' + (meta.filetype === 'image' ? 'Images' : 'Files');

      tinymce.activeEditor.windowManager.openUrl({
        url: url,
        title: 'Filemanager',
        width: window.innerWidth * 0.8,
        height: window.innerHeight * 0.8,
        onMessage: function (api, message) {
          callback(message.content);
        }
      });
    }
  });
</script>
```

For TinyMCE 4 and Summernote, see [docs/integration.md](docs/integration.md) (replace `/laravel-filemanager` there with your prefix).

### Iframe

```html
<iframe src="/filemanager?type=Images" style="width:100%;height:500px;border:0"></iframe>
```

## Configuration reference

All options live in `config/lfm.php`. If your published file is missing a key, the package default is used.

### Routing

| Key | Default | Meaning |
| --- | --- | --- |
| `use_package_routes` | `true` | Register the routes automatically. |
| `middlewares` | `['web', 'auth']` | Middleware for the package routes. |
| `url_prefix` | `'filemanager'` | URL prefix for the package routes. |
| `enable_demo` | follows `APP_DEBUG` | Show `/demo`. Keep it off in production. |

### Folders

| Key | Default | Meaning |
| --- | --- | --- |
| `allow_private_folder` | `true` | Give each user a private folder. |
| `private_folder_name` | `ConfigHandler::class` | Class whose `userField()` returns the private folder name (user id by default). |
| `allow_shared_folder` | `true` | Show a shared folder for all users. |
| `shared_folder_name` | `'shares'` | Name of the shared folder. |
| `folder_categories` | `file`, `image` | Categories, see below. |

Each category has:

| Key | Meaning |
| --- | --- |
| `folder_name` | Folder on the disk (`files`, `photos`). |
| `startup_view` | `grid` or `list`. |
| `max_size` | Largest upload in KB. |
| `thumb`, `thumb_width`, `thumb_height` | Thumbnail settings for the category. |
| `valid_mime` | Allowed MIME types. |

### Storage and uploads

| Key | Default | Meaning |
| --- | --- | --- |
| `disk` | `'public'` | Laravel filesystem disk. |
| `temporary_url_duration` | `30` | Minutes for temporary URLs on private cloud disks. |
| `s3_acls_disabled` | `false` | Set `true` for S3 buckets with ACLs disabled. |
| `paginator.perPage` | `30` | Items per page. |
| `rename_file` | `false` | Give uploads a random unique name. |
| `rename_duplicates` | `false` | Add a suffix instead of failing when the name exists. |
| `alphanumeric_filename` | `false` | Replace non-alphanumeric characters in file names. |
| `alphanumeric_directory` | `false` | Reject non-alphanumeric folder names. |
| `convert_to_alphanumeric` | `false` | Transliterate names to ASCII. |
| `over_write_on_duplicate` | `false` | Replace an existing file with the same name. |
| `should_validate_size` | `false` | Enforce `max_size`. |
| `should_validate_mime` | `true` | Enforce `valid_mime`. |
| `should_validate_extension_matches_mime` | `true` | The extension must match the real file type. |
| `disallowed_mimetypes` | `text/x-php`, `text/html`, `image/svg+xml` | Always refused. |
| `disallowed_extensions` | `php`, `html`, `svg`, `svgz` | Always refused. |
| `php_ini_overrides` | `memory_limit => 256M` | PHP settings during uploads and image work. |

### Images

| Key | Default | Meaning |
| --- | --- | --- |
| `intervention_driver` | `'gd'` | `gd` or `imagick`. |
| `should_create_thumbnails` | `true` | Create thumbnails for raster images. |
| `thumb_folder_name` | `'thumbs'` | Folder for thumbnails. |
| `raster_mimetypes` | jpeg, pjpeg, png | Types that get thumbnails. |
| `thumb_img_width` / `thumb_img_height` | `200` | Thumbnail size in px. |
| `max_image_dimension` | `10000` | Largest width or height for crop and resize. |
| `optimize_uploaded_images` | disabled | Convert, compress and shrink uploads (`format`, `quality`, `max_width`, `max_height`, `progressive`, `keep_original_when_larger`, `mimetypes`). |

### Display

| Key | Default | Meaning |
| --- | --- | --- |
| `item_columns` | name, url, time, icon, … | Fields returned for each item. |
| `is_reverse_view` | `false` | Reverse the default sort. |
| `file_type_array` | pdf, docx, … | Labels shown for file types. |

More detail for every option: [docs/config.md](docs/config.md).

## Private and shared folders

With the defaults, each user sees:

* their private folder, named by user id (`photos/5/`), and
* the shared folder (`photos/shares/`).

Users can't open folders outside these two.

To name private folders differently (for example by team), publish the handler:

```bash
php artisan vendor:publish --tag=lfm_handler
```

Edit `app/Handlers/LfmConfigHandler.php`:

```php
namespace App\Handlers;

class LfmConfigHandler extends \UniSharp\LaravelFilemanager\Handlers\ConfigHandler
{
    public function userField()
    {
        return 'team-' . auth()->user()->team_id;
    }
}
```

and point the config at it:

```php
'private_folder_name' => App\Handlers\LfmConfigHandler::class,
```

## Events

The package fires an event before (`…Is…ing`) and after (`…Was…ed`) each change.

| Subject | Events |
| --- | --- |
| File | `FileIsUploading`, `FileWasUploaded`, `FileIsRenaming`, `FileWasRenamed`, `FileIsMoving`, `FileWasMoving`, `FileIsDeleting`, `FileWasDeleted` |
| Image | `ImageIsUploading`, `ImageWasUploaded`, `ImageIsRenaming`, `ImageWasRenamed`, `ImageIsResizing`, `ImageWasResized`, `ImageIsCropping`, `ImageWasCropped`, `ImageIsDeleting`, `ImageWasDeleted` |
| Folder | `FolderIsCreating`, `FolderWasCreated`, `FolderIsRenaming`, `FolderWasRenamed`, `FolderIsMoving`, `FolderWasMoving`, `FolderIsDeleting`, `FolderWasDeleted` |

All are in the `UniSharp\LaravelFilemanager\Events` namespace. Example listener:

```php
use Illuminate\Support\Facades\Event;
use UniSharp\LaravelFilemanager\Events\ImageWasUploaded;

Event::listen(function (ImageWasUploaded $event) {
    logger()->info('Uploaded: ' . $event->path());
});
```

Details and the methods each event offers: [docs/events.md](docs/events.md).

## Customization

### Look and feel

The interface is styled by `public/vendor/laravel-filemanager/css/lfm.css` (after publishing). Colors and spacing are CSS variables at the top of the file, so you can retheme it by overriding them in your own stylesheet:

```css
:root {
  --lfm-surface: #E9EDF1;   /* page background */
  --lfm-paper:   #FFFFFF;   /* panels and cards */
  --lfm-ink:     #1E2A36;   /* main text, primary buttons */
  --lfm-slate:   #5D6B79;   /* secondary text */
  --lfm-rule:    #D3DAE1;   /* borders */
  --lfm-marker:  #F2A007;   /* selection and confirm */
  --lfm-danger:  #B8402D;   /* delete */
}
```

Fonts are IBM Plex Sans and IBM Plex Sans Arabic, loaded only for the characters a page uses.

### Front-end libraries

The page loads these from the jsDelivr CDN, each with an integrity hash:

| Library | Version | Used for |
| --- | --- | --- |
| jQuery | 3.7.1 | Page behaviour |
| Bootstrap (CSS + JS bundle) | 5.3.8 | Dialogs, sort menu, preview carousel; the RTL build is used for right-to-left languages |
| Font Awesome Free | 6.7.2 | Icons |
| Cropper.js | 1.6.2 | Crop screen |
| Dropzone | 5.9.3 | Uploads |

The resize screen needs no library. If your servers can't reach the CDN, publish the views and point these tags at local copies.

### Views

```bash
php artisan vendor:publish --tag=lfm_view
```

The main page is `resources/views/vendor/laravel-filemanager/index.blade.php`. Keep the element ids used by `script.js` (`#content`, `#tree`, `#nav-buttons`, `#actions`, `#upload`, …) when you change the markup.

### Translations

```bash
php artisan vendor:publish --tag=lfm_lang
```

Edit `resources/lang/vendor/laravel-filemanager/<locale>/lfm.php`. The interface follows `app()->getLocale()`. To add a language, copy the `en` folder and translate it.

More: [docs/customization.md](docs/customization.md).

## Security

This fork hardens the original package. What it does for you:

* Only signed-in users can open the file manager (`auth` middleware by default).
* Every action that changes files uses `POST` with the CSRF token.
* Users can't reach folders outside their private and shared folders; names with `/`, `\`, `..` or NUL are refused.
* Executable and script files are refused: `.php` (and its variants), `.phar`, `.html`, `.htaccess`, `.ini`, SVG, and more. Renaming to such an extension is refused too.
* The file extension must match the real content type, so a PHP file renamed to `.jpg` is refused.
* Crop and resize sizes are limited by `max_image_dimension` to stop memory exhaustion.
* Error messages are escaped before they are shown.
* Third-party scripts are loaded with Subresource Integrity hashes.

What you should still do:

* Restrict access further if not every user should manage files (`middlewares`).
* Keep `enable_demo` off in production.
* Don't add `php`, `html` or `svg` to `valid_mime` or remove them from the disallowed lists.
* If possible, serve uploads from a separate domain or disk with no script execution.

## Upgrading

* From the original package or an older version of this fork: read [docs/upgrade.md](docs/upgrade.md).
* To get a newer 3.x release: `composer update alnefely/laravel-filemanager`.
* After every update run:

```bash
php artisan vendor:publish --tag=lfm_public --force
php artisan view:clear
```

* If you published the views before, publish them again (`--tag=lfm_view --force`) and re-apply your changes, because the interface was rewritten (Bootstrap 5, new crop and resize screens).

## Development

### Project layout

```
config/lfm.php                 Default config
public/css/lfm.css             Interface styles (design tokens at the top)
public/js/script.js            Interface behaviour
public/js/stand-alone-button.js jQuery plugin for form fields
resources/views/               Blade views: index (main page), crop, resize, move, tree, demo
resources/lang/                Translations
src/Lfm.php                    Core helper: paths, config, route definitions, folder checks
src/LfmPath.php                Working with a path: list, upload, create, delete
src/LfmItem.php                One file or folder as shown in the interface
src/LfmStorageRepository.php   Wrapper around the Laravel disk
src/LfmUploadValidator.php     Upload checks (size, type, extension, name)
src/Services/ImageService.php  Thumbnails, crop, resize, optimization
src/Controllers/               One controller per action
src/Middlewares/               CreateDefaultFolder, MultiUser
src/Events/                    Events
src/Handlers/                  Private folder name handlers
tests/                         PHPUnit tests
docs/                          Detailed documentation
```

### Running the tests

```bash
composer install
vendor/bin/phpunit
```

Run one file with `vendor/bin/phpunit tests/LfmPathSecurityTest.php`.
`LfmPathTest`, `LfmTest` and `LfmUploadValidatorTest` need the full Laravel framework (`composer require --dev laravel/framework`); the others run on the package's own dependencies.

Code style is PSR-2: `vendor/bin/phpcs --standard=PSR2 src`.

### Working on the interface

1. Install the package into a Laravel app with a path repository so changes show up immediately:

   ```json
   "repositories": [{ "type": "path", "url": "../laravel-filemanager" }]
   ```

2. Edit files under `public/` and `resources/views/` in the package.
3. Republish the assets: `php artisan vendor:publish --tag=lfm_public --force`.
4. Check desktop, tablet and phone widths, and an RTL locale (`ar`).

### Contributing

Work on a branch, add or update tests for behaviour changes, and update this README (both languages) and `docs/` when you add a config option or change behaviour.

## Troubleshooting

| Problem | Fix |
| --- | --- |
| Page loads without styles | Run `php artisan vendor:publish --tag=lfm_public --force`. |
| Images show as broken | Run `php artisan storage:link` and set `APP_URL` correctly. |
| Redirected to login | The routes use `auth`; sign in or change `middlewares`. |
| Error `Route [login] not defined` | The app has no login page yet. Install an auth starter kit (for example Laravel Breeze) or change `middlewares`. |
| 419 error on delete/rename | CSRF token missing: republish the views, or send `X-CSRF-TOKEN` from your own code. |
| 404 on `/laravel-filemanager` | The default prefix is `/filemanager`; use it or change `url_prefix`. |
| Upload refused for a valid file | Check `valid_mime`, `max_size` and that the extension matches the file type. |
| Large images fail | Raise `php_ini_overrides.memory_limit` or switch `intervention_driver` to `imagick`. |
| `/filemanager/errors` lists problems | Install the missing PHP extensions it names. |

## Credits and license

* Original package by [UniSharp](https://github.com/UniSharp) and [Trevor Sawler](https://github.com/tsawler); maintained upstream by [Stream](https://github.com/streamtw), [Youchen Lee](https://github.com/youchenlee) and [Willem Leuverink](https://github.com/gwleuverink).
* Logo by [@mdnazmulhasan27771](https://github.com/mdnazmulhasan27771) (CC BY 4.0).
* Image processing by [Intervention Image](https://github.com/Intervention/image).
* Released under the [MIT license](LICENSE).
