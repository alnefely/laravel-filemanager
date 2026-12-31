## List of events

Every change fires an event before it happens (`…Is…ing`) and after (`…Was…ed`). All classes are in `UniSharp\LaravelFilemanager\Events`.

| Subject | Events | Methods |
| --- | --- | --- |
| File | `FileIsUploading`, `FileWasUploaded`, `FileIsDeleting`, `FileWasDeleted` | `path()` |
| File | `FileIsRenaming`, `FileWasRenamed`, `FileIsMoving`, `FileWasMoving` | `oldPath()`, `newPath()` |
| Image | `ImageIsUploading`, `ImageWasUploaded`, `ImageIsResizing`, `ImageWasResized`, `ImageIsCropping`, `ImageWasCropped`, `ImageIsDeleting`, `ImageWasDeleted` | `path()` |
| Image | `ImageIsRenaming`, `ImageWasRenamed` | `oldPath()`, `newPath()` |
| Folder | `FolderIsCreating`, `FolderWasCreated`, `FolderIsDeleting`, `FolderWasDeleted` | `path()` |
| Folder | `FolderIsRenaming`, `FolderWasRenamed`, `FolderIsMoving`, `FolderWasMoving` | `oldPath()`, `newPath()` |

When a folder is deleted with its contents, the delete events fire for every file and folder inside it (files first, then folders from the deepest up), then for the folder itself. Thumbnails get no events of their own.

Which events fire:

* For every file, both the `File…` and the `Image…` events fire (upload, rename, delete), even for a PDF. If a listener only cares about images, check the extension, for example `in_array(strtolower(pathinfo($event->path(), PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'])`. (After a delete the file is gone, so its content can't be checked.)
* Moving a file fires only `FileIsMoving` / `FileWasMoving`. There are no image move events.
* Crop and resize fire only the `Image…` events.

What the paths look like:

* Every path is absolute, for example `/var/www/app/storage/app/public/photos/1/cat.jpg`. That includes `oldPath()` and `newPath()` for rename and move.
* On a cloud disk such as S3 the path is the file's key on that disk.
* Crop and resize: `ImageIsCropping` / `ImageIsResizing` give the original image. `ImageWasCropped` / `ImageWasResized` give the image that was written, which is a new file when "save as new" is used.
* `…Was…` events fire only after the change has really happened. A move that is refused (a file with the same name is already in the target folder) fires no event.

## How to use

### One listener per event (Laravel 8+)

In a service provider's `boot()` method:

```php
use Illuminate\Support\Facades\Event;
use UniSharp\LaravelFilemanager\Events\ImageWasUploaded;
use UniSharp\LaravelFilemanager\Events\FileWasRenamed;

Event::listen(function (ImageWasUploaded $event) {
    logger()->info('Image uploaded', ['path' => $event->path()]);
});

Event::listen(function (FileWasRenamed $event) {
    logger()->info('Renamed', ['from' => $event->oldPath(), 'to' => $event->newPath()]);
});
```

### A listener class

```php
namespace App\Listeners;

use UniSharp\LaravelFilemanager\Events\ImageWasUploaded;

class OptimizeUploadedImage
{
    public function handle(ImageWasUploaded $event)
    {
        $path = $event->path();
        // your code
    }
}
```

On Laravel 11+ a listener in `app/Listeners` with a typed `handle()` is found automatically. On older versions, register it in `EventServiceProvider`:

```php
protected $listen = [
    \UniSharp\LaravelFilemanager\Events\ImageWasUploaded::class => [
        \App\Listeners\OptimizeUploadedImage::class,
    ],
];
```

### A subscriber for several events

```php
namespace App\Listeners;

use Illuminate\Events\Dispatcher;
use UniSharp\LaravelFilemanager\Events\ImageWasUploaded;
use UniSharp\LaravelFilemanager\Events\ImageWasDeleted;
use UniSharp\LaravelFilemanager\Events\FolderWasRenamed;

class FilemanagerSubscriber
{
    public function onImageWasUploaded(ImageWasUploaded $event) { /* ... */ }
    public function onImageWasDeleted(ImageWasDeleted $event) { /* ... */ }
    public function onFolderWasRenamed(FolderWasRenamed $event) { /* ... */ }

    public function subscribe(Dispatcher $events)
    {
        $events->listen(ImageWasUploaded::class, [self::class, 'onImageWasUploaded']);
        $events->listen(ImageWasDeleted::class, [self::class, 'onImageWasDeleted']);
        $events->listen(FolderWasRenamed::class, [self::class, 'onFolderWasRenamed']);
    }
}
```

Register it with `Event::subscribe(\App\Listeners\FilemanagerSubscriber::class);` in a service provider, or in `$subscribe` of `EventServiceProvider`.
