<?php

namespace UniSharp\LaravelFilemanager;

use Illuminate\Container\Container;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use UniSharp\LaravelFilemanager\Services\ImageService;
use UniSharp\LaravelFilemanager\Events\FileIsUploading;
use UniSharp\LaravelFilemanager\Events\FileWasUploaded;
use UniSharp\LaravelFilemanager\Events\ImageIsUploading;
use UniSharp\LaravelFilemanager\Events\ImageWasUploaded;
use UniSharp\LaravelFilemanager\Exceptions\InvalidPathException;
use UniSharp\LaravelFilemanager\LfmUploadValidator;

class LfmPath
{
    private $working_dir;
    private $item_name;
    private $is_thumb = false;

    private $helper;

    private ImageService $imageService;

    public function __construct(Lfm $lfm, ImageService $imageService)
    {
        $this->helper = $lfm;
        $this->imageService = $imageService;
    }

    public function __get($var_name)
    {
        if ($var_name == 'storage') {
            return $this->helper->getStorage($this->path('url'));
        }
    }

    public function __call($function_name, $arguments)
    {
        return $this->storage->$function_name(...$arguments);
    }

    public function dir($working_dir)
    {
        $this->working_dir = $working_dir;

        return $this;
    }

    public function thumb($is_thumb = true)
    {
        $this->is_thumb = $is_thumb;

        return $this;
    }

    public function setName($item_name)
    {
        if ($item_name !== null && $item_name !== '' && !$this->helper->isValidItemName($item_name)) {
            throw new InvalidPathException();
        }

        $this->item_name = $item_name;

        return $this;
    }

    public function getName()
    {
        return $this->item_name;
    }

    public function path($type = 'storage')
    {
        if ($type == 'working_dir') {
            // working directory: /{user_slug}
            return $this->translateToLfmPath($this->normalizeWorkingDir());
        } elseif ($type == 'url') {
            // storage: files/{user_slug}
            // storage without folder: {user_slug}
            return $this->helper->getCategoryName() === '.'
                ? ltrim($this->path('working_dir'), '/')
                : $this->helper->getCategoryName() . $this->path('working_dir');
        } elseif ($type == 'storage') {
            // storage: files/{user_slug}
            // storage on windows: files\{user_slug}
            return str_replace(Lfm::DS, $this->helper->ds(), $this->path('url'));
        } else {
            // absolute: /var/www/html/project/storage/app/files/{user_slug}
            // absolute on windows: C:\project\storage\app\files\{user_slug}
            return $this->storage->rootPath() . $this->path('storage');
        }
    }

    public function translateToLfmPath($path)
    {
        return str_replace($this->helper->ds(), Lfm::DS, $path);
    }

    public function url()
    {
        return $this->storage->url($this->path('url'));
    }

    public function folders()
    {
        $all_folders = array_map(function ($directory_path) {
            return $this->pretty($directory_path, true);
        }, $this->storage->directories());

        $folders = array_filter($all_folders, function ($directory) {
            return $directory->name !== $this->helper->getThumbFolderName();
        });

        return $this->sortByColumn($folders);
    }

    public function files()
    {
        $listed = $this->listedFiles();

        if ($listed === null) {
            $files = array_map(function ($file_path) {
                return $this->pretty($file_path);
            }, $this->storage->files());
        } else {
            $files = [];
            foreach ($listed as $file_path => $meta) {
                $files[] = $this->pretty($file_path)->listedAs($meta['bytes'], $meta['time']);
            }
        }

        return $this->sortByColumn($files);
    }

    /**
     * The files of this folder with the size and date the listing already
     * holds: one request for the folder instead of two for each file.
     *
     * @return array|null  path => [bytes, time], or null when the disk can't list this way
     */
    private function listedFiles()
    {
        $files = [];

        try {
            $listing = $this->storage->listContents(false);

            if (!is_iterable($listing)) {
                return null;
            }

            // The listing may be read from the disk only while it is walked.
            foreach ($listing as $entry) {
                if (!$entry instanceof \League\Flysystem\StorageAttributes) {
                    return null;
                }

                if ($entry->isFile()) {
                    $files[$entry->path()] = ['bytes' => $entry->fileSize(), 'time' => $entry->lastModified()];
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        ksort($files, SORT_STRING);

        return $files;
    }

    public function pretty($item_path, $isDirectory = false)
    {
        return Container::getInstance()->makeWith(LfmItem::class, [
            'lfm' => (clone $this)->setName($this->helper->getNameFromPath($item_path)),
            'helper' => $this->helper,
            'isDirectory' => $isDirectory
        ]);
    }

    public function delete()
    {
        if ($this->isDirectory()) {
            return $this->storage->deleteDirectory();
        } else {
            return $this->storage->delete();
        }
    }

    /**
     * Create folder if not exist.
     *
     * @param  string  $path  Real path of a directory.
     * @return bool
     */
    public function createFolder()
    {
        if ($this->storage->exists($this)) {
            return false;
        }

        $this->storage->makeDirectory(0777, true, true);
    }

    public function isDirectory()
    {
        $working_dir = $this->path('working_dir');
        $parent_dir = substr($working_dir, 0, strrpos($working_dir, '/'));

        $parent_directories = array_map(function ($directory_path) {
            return app(static::class)->translateToLfmPath($directory_path);
        }, app(static::class)->dir($parent_dir)->directories());

        return in_array($this->path('url'), $parent_directories);
    }

    /**
     * Check a folder and its subfolders is empty or not.
     *
     * @param  string  $directory_path  Real path of a directory.
     * @return bool
     */
    public function directoryIsEmpty()
    {
        return count($this->storage->allFiles()) == 0;
    }

    public function normalizeWorkingDir()
    {
        $path = $this->working_dir
            ?: $this->helper->input('working_dir')
            ?: $this->helper->getRootFolder();

        if (!$this->helper->isValidWorkingDir($path)) {
            throw new InvalidPathException();
        }

        if ($this->is_thumb) {
            // Prevent if working dir is "/" normalizeWorkingDir will add double "//" that breaks S3 functionality
            $path = rtrim($path, Lfm::DS) . Lfm::DS . $this->helper->getThumbFolderName();
        }

        // A name such as "0" is a real name too.
        if ($this->getName() !== null && $this->getName() !== '') {
            // Prevent if working dir is "/" normalizeWorkingDir will add double "//" that breaks S3 functionality
            $path = rtrim($path, Lfm::DS) . Lfm::DS . $this->getName();
        }

        return $path;
    }

    /**
     * Sort files and directories.
     *
     * @param  mixed  $arr_items  Array of files or folders or both.
     * @return array of object
     */
    public function sortByColumn($arr_items)
    {
        $sort_by = $this->helper->input('sort_type');

        if ($sort_by === 'time') {
            $compare = function ($a, $b) {
                return ((int) $a->time <=> (int) $b->time) ?: strcasecmp($a->name, $b->name);
            };
        } elseif ($sort_by === 'size') {
            $compare = function ($a, $b) {
                return ($a->bytes() <=> $b->bytes()) ?: strcasecmp($a->name, $b->name);
            };
        } else {
            $compare = function ($a, $b) {
                return strcasecmp($a->name, $b->name);
            };
        }

        uasort($arr_items, $compare);

        // "sort_dir=desc" turns the order around, and so does is_reverse_view.
        $reverse = $this->helper->input('sort_dir') === 'desc';
        if (config('lfm.is_reverse_view', false)) {
            $reverse = !$reverse;
        }

        return $reverse ? array_reverse($arr_items) : $arr_items;
    }

    public function error($error_type, $variables = [])
    {
        throw new \Exception($this->helper->error($error_type, $variables));
    }

    // Upload section
    public function upload($file)
    {
        $new_file_name = $this->getNewName($file);
        $new_file_path = $this->setName($new_file_name)->path('absolute');

        event(new FileIsUploading($new_file_path));
        event(new ImageIsUploading($new_file_path));
        try {
            $this->setName($new_file_name)->storage->save($file);
        } catch (\Exception $e) {
            \Log::info($e);
            return $this->error('invalid');
        }

        // The file is stored and valid at this point: a failure while
        // optimizing or making the thumbnail must not turn the upload into
        // an error (the file would stay on disk with no event fired).
        try {
            $new_file_name = $this->optimizeUploadedImage($new_file_name);
        } catch (\Exception $e) {
            \Log::warning($e);
        }

        try {
            $this->generateThumbnail($new_file_name);
        } catch (\Exception $e) {
            \Log::warning($e);
        }
        // generateThumbnail() leaves the path in thumbnail mode, so reset it
        // to make sure the events receive the path of the original file.
        $new_file_path = $this->thumb(false)->setName($new_file_name)->path('absolute');
        event(new FileWasUploaded($new_file_path));
        event(new ImageWasUploaded($new_file_path));

        return $new_file_name;
    }

    public function validateUploadedFile($file)
    {
        $validator = new LfmUploadValidator($file);

        $validator->sizeLowerThanIniMaximum();

        $validator->uploadWasSuccessful();

        if (!config('lfm.over_write_on_duplicate')) {
            $validator->nameIsNotDuplicate($this->getNewName($file), $this);
        }

        $validator->mimetypeIsNotExcutable(config('lfm.disallowed_mimetypes', ['text/x-php', 'text/html']));

        $validator->extensionIsNotExcutable();

        if (config('lfm.should_validate_extension_matches_mime', false)) {
            $validator->extensionMatchesMimeType();
        }

        if (config('lfm.should_validate_mime', false)) {
            $validator->mimeTypeIsValid($this->helper->availableMimeTypes());
        }

        $validator->extensionIsValid(config('lfm.disallowed_extensions', []));

        // An image with huge dimensions would use too much memory when its
        // thumbnail is made, even if the file itself is small.
        if (Str::startsWith((string) $file->getMimeType(), 'image/')
            && $this->imageService->exceedsPixelBudget($this->imageService->pixelCountFromPath($file->getPathname()))
        ) {
            $this->error('image-too-large', ['max' => $this->maxMegapixels()]);
        }

        if (config('lfm.should_validate_size', false)) {
            $validator->sizeIsLowerThanConfiguredMaximum($this->helper->maxUploadSize());
        }

        return true;
    }

    private function optimizeUploadedImage($file_name)
    {
        if (! config('lfm.optimize_uploaded_images.enabled', false)) {
            return $file_name;
        }

        $original_image = $this->pretty($file_name);

        if (!$original_image->isImage()) {
            return $file_name;
        }

        $mime_type = $original_image->mimeType();
        $allowed_mimetypes = (array) config(
            'lfm.optimize_uploaded_images.mimetypes',
            config('lfm.raster_mimetypes', [])
        );

        if (!in_array($mime_type, $allowed_mimetypes)) {
            return $file_name;
        }

        try {
            $contents = $original_image->get();
            $optimized_file_name = $this->optimizedFileName($file_name, $mime_type);
            $optimized_image = $this->imageService->optimizeUpload(
                $contents,
                $mime_type,
                config('lfm.optimize_uploaded_images', [])
            );

            if (config('lfm.optimize_uploaded_images.keep_original_when_larger', true)
                && strlen((string) $optimized_image) >= strlen($contents)
            ) {
                return $file_name;
            }

            if ($optimized_file_name !== $file_name && $this->setName($optimized_file_name)->exists()) {
                return $file_name;
            }

            $this->setName($optimized_file_name)->storage->put($optimized_image, $this->storageOptions());

            if ($optimized_file_name !== $file_name) {
                $this->setName($file_name)->delete();
            }

            return $optimized_file_name;
        } catch (\Throwable $e) {
            \Log::info($e);
        }

        return $file_name;
    }

    private function optimizedFileName($file_name, $mime_type)
    {
        $format = config('lfm.optimize_uploaded_images.format');

        if (!is_string($format) || $format === '') {
            return $file_name;
        }

        $target_mime_type = $this->imageService->outputMimeType($mime_type, $format);
        $extension = $this->imageService->extensionForMimeType($target_mime_type);

        if ($extension === '') {
            return $file_name;
        }

        $name = $this->helper->utf8Pathinfo($file_name, 'filename');

        return $name . '.' . $extension;
    }

    private function getNewName($file)
    {
        $new_file_name = $this->helper->translateFromUtf8(
            trim($this->helper->utf8Pathinfo($file->getClientOriginalName(), "filename"))
        );

        $extension = $file->getClientOriginalExtension();

        if (config('lfm.rename_file') === true) {
            $new_file_name = uniqid();
        } elseif (config('lfm.alphanumeric_filename') === true) {
            $new_file_name = Str::slug($new_file_name);
        }

        if ($extension) {
            $new_file_name_with_extention = $new_file_name . '.' . $extension;
        }

        if (config('lfm.rename_duplicates') === true) {
            $counter = 1;
            $file_name_without_extentions = $new_file_name;
            while ($this->setName(($extension) ? $new_file_name_with_extention : $new_file_name)->exists()) {
                if (config('lfm.alphanumeric_filename') === true) {
                    $suffix = '_'.$counter;
                } else {
                    $suffix = " ({$counter})";
                }
                $new_file_name = $file_name_without_extentions.$suffix;

                if ($extension) {
                    $new_file_name_with_extention = $new_file_name . '.' . $extension;
                }
                $counter++;
            }
        }

        return ($extension) ? $new_file_name_with_extention : $new_file_name;
    }

    public function generateThumbnail($file_name)
    {
        $original_image = $this->pretty($file_name);

        if (!$original_image->shouldCreateThumb()) {
            return;
        }

        // create folder for thumbnails
        $this->setName(null)->thumb(true)->createFolder();

        // generate cropped image content
        $this->setName($file_name)->thumb(true);
        $thumbWidth = $this->helper->shouldCreateCategoryThumb() && $this->helper->categoryThumbWidth() ? $this->helper->categoryThumbWidth() : config('lfm.thumb_img_width', 200);
        $thumbHeight = $this->helper->shouldCreateCategoryThumb() && $this->helper->categoryThumbHeight() ? $this->helper->categoryThumbHeight() : config('lfm.thumb_img_height', 200);

        $image = $this->imageService
            ->read($original_image->get())
            ->cover($thumbWidth, $thumbHeight);

        $encoded_image = $this->imageService->encodeByOriginalMediaType($image, $original_image->mimeType());

        $this->storage->put($encoded_image, $this->storageOptions());
    }

    public function maxMegapixels()
    {
        return round(((int) $this->imageService->maxPixels()) / 1000000, 1);
    }

    /**
     * Write contents to the current item through the storage disk,
     * so it also works on cloud disks such as S3.
     */
    public function putContents($contents)
    {
        $this->storage->put($contents, $this->storageOptions());

        return $this;
    }

    private function storageOptions()
    {
        $config = $this->storage->getConfig();

        if (key_exists('driver', $config) && $config['driver'] == 's3'
            && $this->helper->config('s3_acls_disabled')
        ) {
            return [];
        }

        return 'public';
    }
}
