## Upgrade instructions

  1. Please backup your own `config/lfm.php` before upgrading.

  1. Run commands:

      ```bash
      composer update unisharp/laravel-filemanager

      php artisan vendor:publish --tag=lfm_view --force
      php artisan vendor:publish --tag=lfm_public --force
      php artisan vendor:publish --tag=lfm_config --force

      php artisan route:clear
      php artisan config:clear
      ```

  1. Clear browser cache if page is broken after upgrading.

## Changes in the security update

  * Actions that change files now use `POST` and require Laravel's CSRF token: `delete`, `rename`, `newfolder`, `domove`, `cropimage`, `cropnewimage`, `doresize` and `doresizenew`. If you published the views or call these routes yourself, publish the views again (`--tag=lfm_view --force`) or send `POST` with the `X-CSRF-TOKEN` header.
  * File and folder names containing `/`, `\` or `..` are rejected with HTTP 400.
  * Renaming a file to a different extension follows the upload rules (for example `.php` or `.html` is refused).
  * New config options. A published `config/lfm.php` that lacks them still gets the package defaults below, because the package merges its own config:
    * `max_image_dimension` (default `10000`): largest width/height for crop and resize.
    * `should_validate_extension_matches_mime` (default `true`): the extension must match the detected file type.
    * `enable_demo`: show `/demo`. When missing, the demo follows `APP_DEBUG`.
  * The interface moved to Bootstrap 5.3, Font Awesome 6, Cropper.js 1.6 and Dropzone 5.9, and jQuery UI is no longer loaded. The crop and resize screens were rebuilt: resize now starts at the image's real size and shows the result size. Publish the views again if you published them before.
  * The bundled `cropper.min.*` and `dropzone.min.*` files were removed from `public/`; the libraries load from the CDN like the others.
  * The shipped config now blocks SVG uploads (`svg`, `svgz`, `image/svg+xml`) because SVG files can contain JavaScript, and allows `text/plain` files again.

## Errors with namespace
We have changed namespace from `Unisharp` to `UniSharp`, and change the first character of every namespace into capital.

If you are updating this package and encounter any errors like `Class not found`, please remove this package entirely and reinstall again.
