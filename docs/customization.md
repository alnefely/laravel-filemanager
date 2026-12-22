## Routes

By default the package registers its routes at `/filemanager` with the `web` and `auth` middleware. You can change both in `config/lfm.php`:

```php
'url_prefix' => 'filemanager',
'middlewares' => ['web', 'auth'],
```

To register the routes yourself (for example inside another group), turn the package routes off and add your own group in `routes/web.php`:

```php
// config/lfm.php
'use_package_routes' => false,
```

```php
// routes/web.php
use UniSharp\LaravelFilemanager\Lfm;

Route::group(['prefix' => 'media', 'middleware' => ['web', 'auth']], function () {
    Lfm::routes();
});
```

Keep the `auth` middleware (or a stricter one): it stops anonymous uploads, and private folders need a signed-in user.

Then use the new address in your editor settings, with the `type` parameter:

```js
CKEDITOR.replace('editor', {
  filebrowserImageBrowseUrl: '/media?type=Images',
  filebrowserBrowseUrl: '/media?type=Files'
});
```

## Colors

The colors are CSS variables in the package's `public/css/lfm.css`. That file is placed inside the page from the package itself, so editing the copy published to `public/vendor/laravel-filemanager` changes nothing.

To change them, publish the views (below) and add a `<style>` block right after the `<style>` that holds `lfm.css` in `resources/views/vendor/laravel-filemanager/index.blade.php`:

```html
<style>
  :root {
    --lfm-surface: #F3F5F8;   /* page background */
    --lfm-paper:   #FFFFFF;   /* panels and cards */
    --lfm-ink:     #1B2430;   /* main text */
    --lfm-slate:   #586576;   /* secondary text */
    --lfm-rule:    #DFE4EA;   /* borders */
    --lfm-accent:  #2457D6;   /* main buttons, selection, focus */
    --lfm-marker:  #F2A007;   /* warnings and crop handles */
    --lfm-danger:  #B8402D;   /* delete */
  }
</style>
```

## Views

Publish the views:

```bash
php artisan vendor:publish --tag=lfm_view
```

Then edit them in `resources/views/vendor/laravel-filemanager`. Published views are not updated when you update the package, so publish only the views you change.

## Translations

Publish the translations:

```bash
php artisan vendor:publish --tag=lfm_lang
```

They are copied to `lang/vendor/laravel-filemanager` (on Laravel 8 and older: `resources/lang/vendor/laravel-filemanager`).

* To change a text, edit it in your language's `lfm.php`.
* To add a language, copy the `en` folder to a folder named after the language code, for example `sw`, and translate it.

The file manager follows the app's language (`app()->getLocale()`). For `ar`, `fa`, `he` and `ur` it switches to right-to-left layout.
