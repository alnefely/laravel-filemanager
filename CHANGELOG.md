# Changelog

## v3.0.0

First release of the maintained fork. The package is now `alnefely/laravel-filemanager`, installed from https://github.com/alnefely/laravel-filemanager. The namespace, config keys, routes and publish tags are unchanged. How to move from `unisharp/laravel-filemanager`: [docs/upgrade.md](docs/upgrade.md).

### Security
- Actions that change files (`delete`, `rename`, `newfolder`, `domove`, `cropimage`, `cropnewimage`, `doresize`, `doresizenew`) use `POST` and need the CSRF token.
- Users can't reach folders outside their private and shared folders; names with `/`, `\`, `..` or NUL are refused.
- Executable and script files are refused on upload and rename (`php*`, `phar`, `html`, `htaccess`, `ini`, SVG, …).
- The extension must match the real file type (`should_validate_extension_matches_mime`, on by default).
- Crop and resize sizes are capped by `max_image_dimension` (default 10000).
- Error messages are escaped; third-party scripts load with SRI hashes.
- `/demo` is only registered when `enable_demo` is on (follows `APP_DEBUG` when unset).

### Interface
- Rebuilt, responsive layout: sidebar with folder tree (a drawer on phones), top bar with search, view switch and sort, bottom tray for selected items.
- Right-to-left layout for Arabic, Hebrew, Persian and Urdu.
- New crop screen (Cropper.js) and resize screen (real-size fields, proportion lock, presets, draggable handle).
- Live search, keyboard shortcuts, lazy-loaded thumbnails.
- Bootstrap 5.3, Font Awesome 6, Cropper.js 1.6, Dropzone 5.9; jQuery UI removed.

### Fixes
- Refused uploads show the server's reason again (Dropzone 5.9 compatibility).
- Dialogs close even when Enter is pressed while they are still opening.
- Folders use the design's folder icon.
- Upload events report the real file path.
- `.txt` uploads work again.
- Works with Intervention Image 3 and 4 without version checks.

### Tested
- Installed into a fresh Laravel 13 app with Intervention Image 4.4: upload, thumbnails, crop, resize, new folder, rename, move, delete, refused uploads and forged requests all checked in a real browser, in English and Arabic.

### Docs
- Full README in English (`README.md`) and Arabic (`README.ar.md`).
