<?php

namespace UniSharp\LaravelFilemanager\Controllers;

use Illuminate\Support\Facades\Storage;

class DownloadController extends LfmController
{
    public function getDownload()
    {
        $file_name = $this->requireItemName(request('file'));
        $file = $this->lfm->setName($file_name);
        $disk = Storage::disk($this->helper->config('disk'));

        // Only files can be downloaded, not folders.
        if (!$disk->exists($file->path('storage')) || $file->isDirectory()) {
            abort(404);
        }

        return $disk->download($file->path('storage'), $file_name);
    }
}
