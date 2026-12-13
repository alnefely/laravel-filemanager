## Requirements

* PHP 8.1 or newer
* Laravel 6 to 13
* PHP extensions: `fileinfo`, `exif`, and `gd` or `imagick`
* A login page in your app (the routes use the `auth` middleware)

[intervention/image](https://github.com/Intervention/image) 3 or 4 is installed with the package. You don't need `intervention/image-laravel`: the package sets up the image driver itself (`intervention_driver` in `config/lfm.php`).

## Install

Run these in your Laravel project:

```bash
composer config repositories.laravel-filemanager vcs https://github.com/alnefely/laravel-filemanager
composer require alnefely/laravel-filemanager:^3.0

php artisan vendor:publish --tag=lfm_config
php artisan vendor:publish --tag=lfm_public
php artisan storage:link
```

Then set `APP_URL` in `.env` to the address you open the site with, including the port.

Sign in and open `/filemanager`.

Notes:

* If the project has the original `unisharp/laravel-filemanager`, remove it first: `composer remove unisharp/laravel-filemanager`.
* `dev-master` instead of `^3.0` gives you unreleased changes.
* Make sure the web server can write to `storage/app/public`.

## Using your own route group (optional)

The package registers its routes at `/filemanager` with the `web` and `auth` middleware. To use a different URL or middleware, either change `url_prefix` and `middlewares` in `config/lfm.php`, or register the routes yourself:

1. Turn the package routes off in `config/lfm.php`, otherwise the routes are registered twice:

    ```php
    'use_package_routes' => false,
    ```

2. Add a group in `routes/web.php`. Keep `web` (sessions and CSRF) and `auth`:

    ```php
    Route::group(['prefix' => 'media', 'middleware' => ['web', 'auth']], function () {
        \UniSharp\LaravelFilemanager\Lfm::routes();
    });
    ```

3. Use the same prefix (`/media` here) in your editor settings and in `$('#lfm').filemanager('image', { prefix: '/media' })`.

## Demo page

With `enable_demo` on (it follows `APP_DEBUG` when not set), `/filemanager/demo` shows every integration on one page.

## What's next

* [Integration](integration.md): CKEditor, TinyMCE, Summernote, a form field, JavaScript, iframe.
* [Config](config.md): every option.
* [Customization](customization.md): views, translations, colors.
