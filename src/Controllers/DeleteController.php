<?php

namespace UniSharp\LaravelFilemanager\Controllers;

use Illuminate\Support\Facades\Storage;
use UniSharp\LaravelFilemanager\Events\FileIsDeleting;
use UniSharp\LaravelFilemanager\Events\FileWasDeleted;
use UniSharp\LaravelFilemanager\Events\FolderIsDeleting;
use UniSharp\LaravelFilemanager\Events\FolderWasDeleted;
use UniSharp\LaravelFilemanager\Events\ImageIsDeleting;
use UniSharp\LaravelFilemanager\Events\ImageWasDeleted;

class DeleteController extends LfmController
{
    /**
     * Delete image and associated thumbnail.
     *
     * @return mixed
     */
    public function getDelete()
    {
        $item_names = (array) request('items');
        // Folders the user confirmed to delete with everything inside.
        $recursive = array_filter((array) request('recursive'), 'is_string');
        $errors = [];
        $not_empty = [];
        $deleted = 0;

        foreach ($item_names as $name_to_delete) {
            if (!is_string($name_to_delete) || trim($name_to_delete) === '') {
                array_push($errors, parent::error('folder-name'));
                continue;
            }

            $file = $this->lfm->setName($name_to_delete);

            if (!Storage::disk($this->helper->config('disk'))->exists($file->path('storage'))) {
                $errors[] = parent::error('folder-not-found', ['folder' => $name_to_delete]);
                continue;
            }

            $file_to_delete = $this->lfm->pretty($name_to_delete);
            $file_path = $this->lfm->setName($name_to_delete)->path('absolute');

            if ($this->lfm->setName($name_to_delete)->isDirectory()) {
                // Leftover thumbnails don't count: the folder looks empty to the user.
                $files_inside = count($this->contentsOf($name_to_delete)['files']);

                if ($files_inside > 0) {
                    if (in_array($name_to_delete, $recursive, true)) {
                        if ($this->deleteFolderWithContents($name_to_delete, $file_path)) {
                            $deleted++;
                        } else {
                            $errors[] = parent::error('other') . $name_to_delete;
                        }
                        continue;
                    }

                    $not_empty[] = [
                        'name' => $name_to_delete,
                        'files' => $files_inside,
                    ];
                    continue;
                }

                event(new FolderIsDeleting($file_path));

                $this->lfm->setName($name_to_delete)->delete();

                event(new FolderWasDeleted($file_path));
            } else {
                event(new FileIsDeleting($file_path));
                event(new ImageIsDeleting($file_path));

                if ($file_to_delete->isImage()) {
                    $this->lfm->setName($name_to_delete)->thumb()->delete();
                }

                $this->lfm->thumb(false)->setName($name_to_delete)->delete();

                event(new FileWasDeleted($file_path));
                event(new ImageWasDeleted($file_path));
            }

            $deleted++;
        }

        // The file manager asks for the outcome of each part of the request.
        if (request('details')) {
            return response()->json(compact('deleted', 'errors', 'not_empty'));
        }

        foreach ($not_empty as $folder) {
            $errors[] = parent::error('delete-folder') . ' (' . $folder['name'] . ')';
        }

        if (count($errors) > 0) {
            return response()->json($errors, 400);
        }

        return parent::$success_response;
    }

    /**
     * Files and folders inside a folder, at any depth, as disk paths.
     * Thumbnail folders are left out: they are not items of their own.
     *
     * @param  string  $folder_name
     * @return array  ['files' => [...], 'folders' => [...]]
     */
    private function contentsOf($folder_name)
    {
        $disk = Storage::disk($this->helper->config('disk'));
        $folder = $this->lfm->thumb(false)->setName($folder_name)->path('storage');
        $thumbs = $this->helper->getThumbFolderName();

        $visible = function ($path) use ($folder, $thumbs) {
            $inside = str_replace('\\', '/', substr($path, strlen($folder)));

            return !in_array($thumbs, explode('/', $inside), true);
        };

        return [
            'files' => array_values(array_filter($disk->allFiles($folder), $visible)),
            'folders' => array_values(array_filter($disk->allDirectories($folder), $visible)),
        ];
    }

    /**
     * Delete a folder with everything inside it. Events fire for every file
     * and folder inside, as if each had been deleted on its own.
     *
     * @param  string  $folder_name
     * @param  string  $folder_path  Absolute path of the folder.
     * @return bool
     */
    private function deleteFolderWithContents($folder_name, $folder_path)
    {
        $disk = Storage::disk($this->helper->config('disk'));
        $contents = $this->contentsOf($folder_name);
        $files = array_map([$disk, 'path'], $contents['files']);
        // Deepest folders first, the folder itself last.
        $folders = array_merge(array_reverse(array_map([$disk, 'path'], $contents['folders'])), [$folder_path]);

        foreach ($files as $path) {
            event(new FileIsDeleting($path));
            event(new ImageIsDeleting($path));
        }
        foreach ($folders as $path) {
            event(new FolderIsDeleting($path));
        }

        if ($this->lfm->thumb(false)->setName($folder_name)->delete() === false) {
            return false;
        }

        foreach ($files as $path) {
            event(new FileWasDeleted($path));
            event(new ImageWasDeleted($path));
        }
        foreach ($folders as $path) {
            event(new FolderWasDeleted($path));
        }

        return true;
    }
}
