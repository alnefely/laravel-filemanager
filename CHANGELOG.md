# Changelog

## v3.0.1

Security and reliability fixes from a full review of v3.0.0. Update with `composer update alnefely/laravel-filemanager`.

### Security
- Renaming checks the file's real content: a text file can no longer be renamed to `.xml`, `.svg`, `.js` and similar, which could run script on your site (stored XSS).
- New `max_image_pixels` setting (default 50 million): images are measured before they are read. A small file with huge dimensions (a "decompression bomb") is refused on upload, and crop/resize results over the limit are refused, instead of using gigabytes of server memory.
- Moving never replaces a file that is already in the target folder, never creates the target folder, and a folder can't be moved into itself.
- Empty item names are refused (they pointed at the current folder itself).
- A working folder must start with `/` (with only shared folders on, `x` could reach the sibling folder `filesx`).
- `/upload` accepts `POST` only.

### Fixes
- Crop and resize work on cloud disks such as S3 (they read and write through the disk).
- "Save as new" crop and resize get their own thumbnail, and a resized image's thumbnail is updated.
- A failed thumbnail or optimization no longer turns a stored upload into an error.
- `raster_mimetypes` now really controls which images get thumbnails (webp added to the default list). Other images are shown with their own URL.
- Folder names are converted (`convert_to_alphanumeric`) before the "already exists" check, and an empty result is refused.
- Events: move events fire for every file and folder with the real paths, `…IsDeleting` fires only for items that will be deleted, `FolderIsCreating` fires only when the folder will be created, and crop/resize `…Was…` events give the written file. All paths are absolute.
- Downloads stream from the disk (no full copy in memory on S3), and a folder name returns 404.
- An array `type` parameter no longer causes a server error.
- Translations publish to `lang/vendor/laravel-filemanager` on Laravel 9+.

### Interface
- Dragging files from the desktop opens the upload dialog; dragging other things doesn't.
- Double-click opens an item without toggling its selection twice.
- Breadcrumbs are real buttons (keyboard and screen reader friendly).
- Phone drawer: `aria-expanded`, focus moves into it and back, Escape closes it, and its links can't be reached while it is closed.
- The crop and resize screens clean up after themselves (no leftover listeners).
- After a failed move the list is reloaded to show the real state.
- New demo page: Bootstrap 5, TinyMCE 6, CKEditor 4.22, Summernote (Bootstrap 5), both stand-alone buttons and the embedded view.

### Docs
- Rewritten: installation, security, events, integration (CKEditor 5 upload, TinyMCE 5/6/7, `callback` parameter), customization; config docs list every option.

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
