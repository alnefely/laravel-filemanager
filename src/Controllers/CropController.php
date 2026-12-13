<?php

namespace UniSharp\LaravelFilemanager\Controllers;

use UniSharp\LaravelFilemanager\Services\ImageService;
use UniSharp\LaravelFilemanager\Events\ImageIsCropping;
use UniSharp\LaravelFilemanager\Events\ImageWasCropped;

class CropController extends LfmController
{
    private ImageService $imageService;

    public function __construct(ImageService $imageService)
    {
        $this->imageService = $imageService;
        parent::__construct();
    }
    
    /**
     * Show crop page.
     *
     * @return mixed
     */
    public function getCrop()
    {
        return view('laravel-filemanager::crop')
            ->with([
                'working_dir' => request('working_dir'),
                'img' => $this->lfm->pretty(request('img'))
            ]);
    }

    /**
     * Crop the image (called via ajax).
     */
    public function getCropImage($overWrite = true)
    {
        $image_name = request('img');
        $image_path = $this->lfm->setName($image_name)->path('absolute');
        $crop_path = $image_path;

        if (! $overWrite) {
            $crop_path = $this->lfm->setName($this->suffixedName($image_name, '_cropped_' . time()))->path('absolute');
        }

        if (!$this->lfm->setName($image_name)->exists()) {
            abort(404);
        }

        event(new ImageIsCropping($image_path));

        // Pass the values in a fixed order and keep them in a sane range.
        $max = $this->maxImageDimension();
        $width = $this->clamp(request('dataWidth'), 1, $max);
        $height = $this->clamp(request('dataHeight'), 1, $max);
        $x = $this->clamp(request('dataX'), 0, $max);
        $y = $this->clamp(request('dataY'), 0, $max);

        $this->imageService
            ->decodePath($image_path)
            ->crop($width, $height, $x, $y)
            ->save($crop_path);

        // make new thumbnail
        $this->lfm->generateThumbnail($image_name);

        event(new ImageWasCropped($image_path));
    }

    public function getNewCropImage()
    {
        $this->getCropimage(false);
    }
}
