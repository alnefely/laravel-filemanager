## Upgrade instructions

  1. Please backup your own `config/lfm.php` before upgrading.

  1. Run commands:

      ```bash
      composer update alnefely/laravel-filemanager

      php artisan vendor:publish --tag=lfm_view --force
      php artisan vendor:publish --tag=lfm_public --force
      php artisan vendor:publish --tag=lfm_config --force

      php artisan route:clear
      php artisan config:clear
      ```

  1. Clear browser cache if page is broken after upgrading.

## Moving from unisharp/laravel-filemanager to alnefely/laravel-filemanager (v3.0.0)

The package name changed; the PHP namespace (`UniSharp\LaravelFilemanager`), config keys, routes and publish tags did not.

  1. Back up `config/lfm.php` and any published views.
  1. Swap the package:

      ```bash
      composer remove unisharp/laravel-filemanager
      composer config repositories.laravel-filemanager vcs https://github.com/alnefely/laravel-filemanager
      composer require alnefely/laravel-filemanager:^3.0
      ```

  1. Publish the assets and views again (the interface was rebuilt):

      ```bash
      php artisan vendor:publish --tag=lfm_public --force
      php artisan vendor:publish --tag=lfm_view --force
      php artisan view:clear
      ```

  1. If your own code points at `vendor/unisharp/laravel-filemanager/...`, change it to `vendor/alnefely/laravel-filemanager/...`.

## Changes in the security update

  * Actions that change files now use `POST` and require Laravel's CSRF token: `delete`, `rename`, `newfolder`, `domove`, `cropimage`, `cropnewimage`, `doresize` and `doresizenew`. If you published the views or call these routes yourself, publish the views again (`--tag=lfm_view --force`) or send `POST` with the `X-CSRF-TOKEN` header.
  * File and folder names containing `/`, `\` or `..` are rejected with HTTP 400.
  * Renaming a file to a different extension follows the upload rules (for example `.php` or `.html` is refused).
  * New config options. A published `config/lfm.php` that lacks them still gets the package defaults below, because the package merges its own config:
    * `max_image_dimension` (default `10000`): largest width/height for crop and resize.
    * `should_validate_extension_matches_mime` (default `true`): the extension must match the detected file type.
    * `enable_demo`: show `/demo`. When missing, the demo follows `APP_DEBUG`.
    * `max_image_pixels` (default `50000000`, since v3.0.1): images bigger than this (width × height) are refused on upload and can't be produced by crop or resize. Raise it if your users upload very large photos.
  * Since v3.0.1, `raster_mimetypes` really decides which images get thumbnails, and the shipped config adds `image/webp` to it. With a published config that lacks `image/webp`, webp images are shown with their own URL instead of a thumbnail.
  * The interface moved to Bootstrap 5.3, Font Awesome 6, Cropper.js 1.6 and Dropzone 5.9, and jQuery UI is no longer loaded. The crop and resize screens were rebuilt: resize now starts at the image's real size and shows the result size. Publish the views again if you published them before.
  * The bundled `cropper.min.*` and `dropzone.min.*` files were removed from `public/`; the libraries load from the CDN like the others.
  * The shipped config now blocks SVG uploads (`svg`, `svgz`, `image/svg+xml`) because SVG files can contain JavaScript, and allows `text/plain` files again.

