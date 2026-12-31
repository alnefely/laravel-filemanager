# Changelog

## v3.0.5

Update with `composer update alnefely/laravel-filemanager`.

### Fixes
- A private folder with several levels, such as `admins/3`, works again (v3.0.2 to v3.0.4 treated it as missing). The back button and the path at the top stop at the user's own folder instead of trying to open the closed folder above it.
- When a folder can't be opened, the file manager stays in the folder on screen, so the next upload goes to the right place.
- An error page from the server is shown as one clear sentence, not as raw HTML.
- Pictures load on S3 with signed addresses. Since v3.0.2 a version number was added to each address, which breaks the signature.
- A folder that holds only leftover thumbnails counts as empty when you delete it.
- When moving or renaming a picture fails, its thumbnail stays with it.
- Published views from older versions: dates no longer run outside the cards.

## v3.0.4

Update with `composer update alnefely/laravel-filemanager`. If you published the views, publish them again to get the new buttons, file sizes and sort options.

### Security
- With private folders off (`allow_private_folder` set to `false`), only the shared folder can be opened. Before, a signed-in user could reach other folders of the same category, such as private folders left from an earlier setup, by typing their path.

### Interface
- New refresh button beside the sort menu: it reads the folder list and the current folder again, and keeps your page and search.
- A folder that still has files in it can be deleted with its contents. The file manager first shows the folder's name and how many files it holds, and deletes only after you press "Delete with contents".
- The list view shows each file's size.
- Sort by size, and choose ascending or descending. Picking a sort starts with the usual direction: A to Z, newest first, largest first.
- After an action, a tidy dialog says what worked and what didn't, for example "Deleted: 3".
- After a delete you stay on the same page of files (or the page before it, if that page is now empty).

### Fixes
- Deleting files together with a folder that isn't empty now updates the list. The files were deleted but stayed on screen, because the refused folder made the whole request count as failed.
- Sorting by date compares the dates as numbers.

### For developers
- `item_columns` now includes `size` by default. A published config that still has the old default list gets `size` too; a list you changed is kept as it is.
- File sizes and dates are read from the folder listing, with no extra request per file (useful on S3).
- Deleting a folder with its contents fires the delete events for every file and folder inside it. Thumbnails are removed without events of their own, as before.
- `POST delete` accepts `recursive[]` (folder names to delete with their contents) and `details=1` (answer with `deleted`, `errors` and `not_empty`). Without them it answers as before.
- `jsonitems` accepts `sort_type=size` and `sort_dir=desc`.

## v3.0.3

A clearer, more modern interface that works in small windows. Update with `composer update alnefely/laravel-filemanager`, then run `php artisan vendor:publish --tag=lfm_public --force` for the larger picker window. If you published the views, publish them again to get the new layout.

### Interface
- "Upload" and "New folder" are large, labelled buttons above the files in every window size. Before, small windows showed only a small upload icon and hid "New folder" in a menu.
- The folder list stays on screen from 768px wide (it was 992px), so it shows in the usual 900×600 picker window.
- Every action for a selected file (rename, move, crop, delete...) is always visible with its name. Before, the last ones were faded out or had to be scrolled to.
- The selection bar no longer covers the file you just selected.
- Crop and resize fit the window, with the save buttons always in view.
- The picker opens in a larger, centered window (up to 1200×800). `$('#lfm').filemanager('image', {features: '...'})` sets your own window features.
- New look: one blue for main actions and selection, amber folders, card-style files, and dates in their own column in the list.
- Ctrl/Cmd + click adds a file to the selection.
- Clearer wording in English and Arabic, and a title on the move dialog.

### Fixes
- A user without a private folder (for example, signed in with another guard) goes straight to the shared folder when it is allowed, instead of being refused. They can open only the shared folder. With `allow_shared_folder` off they are still refused.
- With only the shared folder on, the top level (`/`) opens the shared folder directly.
- Crop works when pictures are on another domain, such as S3 or a CDN.

### Requirements
- PHP 8.2 or newer.

## v3.0.2

Fixes from a second full review. Update with `composer update alnefely/laravel-filemanager`.

### Security
- Crop and resize read the stored file as image bytes only. A text file holding a path, a link or base64 text can no longer make the server read something else, and non-images (and SVG) are refused with 415.
- The pixel limit (`max_image_pixels`) counts every frame of an animated GIF.
- Names with a hidden executable part, such as `shell.php.gif`, are refused on upload and on rename.
- With private folders on, a user without a usable folder name (empty, invalid or the shared folder's name) is refused instead of landing in the top folder that holds every user's folder.
- A `working_dir` outside the user's own and shared folders is refused (403) instead of being quietly replaced.
- A folder can't be created or renamed with the thumbnails folder's name.
- The unused, unrouted `RedirectController` was removed.

### Fixes
- Renaming a file or folder to `0` works.
- Moving reports a failure (for example on S3) instead of claiming success.
- Arabic names and names with `#` or spaces get working links on the local disk.
- Array values in `keyword` or `type` no longer cause errors.
- Category thumbnails default to 200×200, matching the grid.
- Requires Laravel 9 to 13 and league/flysystem 3, as the code already did.

### Interface
- Page numbers are buttons (keyboard friendly), wrap on small screens and show fewer numbers on phones. The current page is announced, and a new page starts at its first item.
- Pictures are shown fresh right after a crop or resize, not from the browser cache.
- Files dropped anywhere on the page are uploaded instead of opening in the browser, and the upload dialog doesn't open over another dialog.
- Opening another folder clears the search box.
- Escape inside a dialog closes only the dialog, not the selection.
- Pressing Enter twice in the name dialog sends one request.
- A trailing slash in the file manager address no longer breaks it.
- After a batch upload the list reloads once, and the upload dialog starts empty the next time.
- Previewing a file that isn't an image shows a file icon.
- Screen readers: selected items are announced, dialogs have names, focus returns to where it was after a dialog closes, and the phone drawer keeps the keyboard inside while open. The focus ring is darker and easier to see.
- The `callback` address parameter only calls a function on the page that opened the file manager.

### Project
- Tests run on GitHub Actions (PHP 8.2 to 8.4), and the package download no longer includes tests, docs images or the old demo files.
- Documentation updated: address parameters, the promise helper, colors, events and config notes.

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
