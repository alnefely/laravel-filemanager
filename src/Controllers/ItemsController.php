<?php

namespace UniSharp\LaravelFilemanager\Controllers;

use Illuminate\Support\Facades\Storage;
use UniSharp\LaravelFilemanager\Events\FileIsMoving;
use UniSharp\LaravelFilemanager\Events\FileWasMoving;
use UniSharp\LaravelFilemanager\Events\FolderIsMoving;
use UniSharp\LaravelFilemanager\Events\FolderWasMoving;

class ItemsController extends LfmController
{
    /**
     * Get the images to load for a selected folder.
     *
     * @return mixed
     */
    public function getItems()
    {
        $currentPage = self::getCurrentPageFromRequest();

        $perPage = $this->helper->getPaginationPerPage();
        $items = array_merge($this->lfm->folders(), $this->lfm->files());

        $keyword = request()->input('keyword', '');
        $keyword = is_string($keyword) ? trim($keyword) : '';
        if ($keyword !== '') {
            $items = array_filter($items, function ($item) use ($keyword) {
                return mb_stripos($item->name, $keyword) !== false;
            });
        }

        return [
            'items' => array_map(function ($item) {
                return $item->fill()->attributes;
            }, array_slice($items, ($currentPage - 1) * $perPage, $perPage)),
            'paginator' => [
                'current_page' => $currentPage,
                'total' => count($items),
                'per_page' => $perPage,
            ],
            'display' => $this->helper->getDisplayMode(),
            'working_dir' => $this->lfm->path('working_dir'),
        ];
    }

    public function move()
    {
        $items = request('items');
        $folder_types = array_filter(['user', 'share'], function ($type) {
            return $this->helper->allowFolderType($type);
        });
        return view('laravel-filemanager::move')
            ->with([
                'root_folders' => array_map(function ($type) use ($folder_types) {
                    $path = $this->lfm->dir($this->helper->getRootFolder($type));

                    return (object) [
                        'name' => trans('laravel-filemanager::lfm.title-' . $type),
                        'url' => $path->path('working_dir'),
                        'children' => $path->folders(),
                        'has_next' => ! ($type == end($folder_types)),
                    ];
                }, $folder_types),
            ])
            ->with('items', $items);
    }

    public function doMove()
    {
        $target = $this->helper->input('goToFolder');
        $items = (array) $this->helper->input('items');

        if (!is_string($target) || !$this->helper->isWorkingDirAllowed($target)) {
            abort(403);
        }

        // The target folder must already exist: moving must not create
        // folders (that would bypass the folder name rules).
        $disk = Storage::disk($this->helper->config('disk'));
        $target_storage_path = (clone $this->lfm)->thumb(false)->dir($target)->setName(null)->path('storage');
        $target_exists = method_exists($disk, 'directoryExists')
            ? $disk->directoryExists($target_storage_path)
            : $disk->exists($target_storage_path);

        if (!$target_exists) {
            abort(404);
        }

        $errors = [];

        foreach ($items as $item) {
            $item = $this->requireItemName($item);

            $source = (clone $this->lfm)->thumb(false)->setName($item);

            if (!$disk->exists($source->path('storage'))) {
                abort(404);
            }

            $is_directory = $source->isDirectory();
            $destination = (clone $this->lfm)->thumb(false)->dir($target)->setName($item);

            // Never replace an item that is already in the target folder.
            if ($destination->exists()) {
                $errors[] = parent::error($is_directory ? 'folder-exist' : 'file-exist') . ' (' . $item . ')';
                continue;
            }

            // A folder cannot be moved into itself or one of its sub folders.
            $source_dir = rtrim($source->path('working_dir'), '/');
            if ($is_directory && ($target === $source_dir || strpos(rtrim($target, '/') . '/', $source_dir . '/') === 0)) {
                $errors[] = parent::error('move-into-itself');
                continue;
            }

            $old_path = $source->path('absolute');
            $new_path = $destination->path('absolute');

            if ($is_directory) {
                event(new FolderIsMoving($old_path, $new_path));
            } else {
                event(new FileIsMoving($old_path, $new_path));
            }

            $old_item = $this->lfm->pretty($item);
            $has_thumb = !$is_directory && $old_item->hasThumb();

            if ($source->move($destination) === false) {
                $errors[] = parent::error('other') . $item;
                continue;
            }

            // After the file itself: a failed move keeps its thumbnail.
            if ($has_thumb) {
                $thumb_destination = (clone $this->lfm)->dir($target)->setName($item)->thumb();
                (clone $this->lfm)->setName($item)->thumb()->move($thumb_destination);
            }

            if ($is_directory) {
                event(new FolderWasMoving($old_path, $new_path));
            } else {
                event(new FileWasMoving($old_path, $new_path));
            }
        }

        if (count($errors) > 0) {
            return response()->json($errors, 400);
        }

        return parent::$success_response;
    }

    private static function getCurrentPageFromRequest()
    {
        // Avoid deprecated Request::get() usage (Symfony 7.4+).
        $currentPage = (int) request()->input('page', 1);
        $currentPage = $currentPage < 1 ? 1 : $currentPage;

        return $currentPage;
    }
}
