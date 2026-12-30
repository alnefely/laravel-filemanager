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
        $errors = [];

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
                if (! $this->lfm->setName($name_to_delete)->directoryIsEmpty()) {
                    array_push($errors, parent::error('delete-folder') . ' (' . $name_to_delete . ')');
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
        }

        if (count($errors) > 0) {
            return response()->json($errors, 400);
        }

        return parent::$success_response;
    }
}
