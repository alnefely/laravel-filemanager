<?php

namespace UniSharp\LaravelFilemanager\Controllers;

use Illuminate\Support\Str;
use UniSharp\LaravelFilemanager\Events\FolderIsCreating;
use UniSharp\LaravelFilemanager\Events\FolderWasCreated;

class FolderController extends LfmController
{
    /**
     * Get list of folders as json to populate treeview.
     *
     * @return mixed
     */
    public function getFolders()
    {
        $folder_types = array_filter(['user', 'share'], function ($type) {
            return $this->helper->allowFolderType($type);
        });

        return view('laravel-filemanager::tree')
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
            ]);
    }

    /**
     * Add a new folder.
     *
     * @return mixed
     */
    public function getAddfolder()
    {
        $folder_name = $this->helper->input('name');

        try {
            if (!is_string($folder_name) || trim($folder_name) === '') {
                return $this->helper->error('folder-name');
            }

            // Apply the name rules first, so the checks below and the
            // events use the name the folder will really have.
            if (config('lfm.alphanumeric_directory')) {
                if (config('lfm.convert_to_alphanumeric')) {
                    $folder_name = Str::slug($folder_name);

                    // e.g. a name made only of emoji has nothing left
                    if ($folder_name === '') {
                        return $this->helper->error('folder-alnum');
                    }
                } elseif (preg_match('/[^\w\-_]/i', $folder_name)) {
                    return $this->helper->error('folder-alnum');
                }
            }

            // The thumbnails folder is hidden from the list, so a folder with
            // that name would disappear.
            if ($folder_name === $this->helper->getThumbFolderName()
                || $this->lfm->setName($folder_name)->exists()
            ) {
                return $this->helper->error('folder-exist');
            }

            $new_path = $this->lfm->setName($folder_name)->path('absolute');

            event(new FolderIsCreating($new_path));

            $this->lfm->setName($folder_name)->createFolder();
        } catch (\Exception $e) {
            return $e->getMessage();
        }

        event(new FolderWasCreated($new_path));

        return parent::$success_response;
    }
}
