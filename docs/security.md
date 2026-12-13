## Security

The file manager lets people upload files to your server, so only trusted, signed-in users should reach it.

### Default routes

The package routes use the middleware in `config/lfm.php`:

```php
'middlewares' => ['web', 'auth'],
```

Keep `web` (sessions and CSRF protection) and `auth`. Add your own rules if not every user should manage files, for example:

```php
'middlewares' => ['web', 'auth', 'can:manage-files'],
```

### Your own routes

If you register the routes yourself, set `'use_package_routes' => false` and wrap them the same way:

```php
Route::group(['prefix' => 'filemanager', 'middleware' => ['web', 'auth']], function () {
    \UniSharp\LaravelFilemanager\Lfm::routes();
});
```

### What the package does for you

* Actions that change files use `POST` and need Laravel's CSRF token.
* Users stay inside their private folder and the shared folder; names with `/`, `\`, `..` or NUL are refused.
* Script and executable files are refused on upload and rename (`php` and its variants, `phar`, `html`, `htaccess`, `ini`, SVG, …).
* The extension must match the real file type (`should_validate_extension_matches_mime`).
* Crop and resize sizes are capped by `max_image_dimension`.

### What you should still do

* Keep `enable_demo` off in production.
* Don't add `php`, `html` or `svg` to `valid_mime`, and don't remove them from `disallowed_mimetypes` / `disallowed_extensions`.
* If you can, serve uploads from a domain or disk that doesn't run scripts.
