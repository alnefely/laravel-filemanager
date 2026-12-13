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
                'img' => $this->lfm->pretty($this->requireItemName(request('img')))
            ]);
    }

    /**
     * Crop the image (called via ajax).
     */
    public function getCropImage($overWrite = true)
    {
        $image_name = $this->requireItemName(request('img'));

        if (!$this->lfm->setName($image_name)->exists()) {
            abort(404);
        }

        $target_name = $overWrite ? $image_name : $this->suffixedName($image_name, '_cropped_' . time());
        $image_path = $this->lfm->setName($image_name)->path('absolute');
        $target_path = $this->lfm->setName($target_name)->path('absolute');

        // Pass the values in a fixed order and keep them in a sane range.
        $max = $this->maxImageDimension();
        $width = $this->clamp(request('dataWidth'), 1, $max);
        $height = $this->clamp(request('dataHeight'), 1, $max);
        $x = $this->clamp(request('dataX'), 0, $max);
        $y = $this->clamp(request('dataY'), 0, $max);

        $original = $this->lfm->pretty($image_name);

        if ($response = $this->rejectNonImage($original)) {
            return $response;
        }

        $contents = (string) $original->get();

        if ($response = $this->rejectTooManyPixels($width, $height, $contents)) {
            return $response;
        }

        event(new ImageIsCropping($image_path));

        try {
            $image = $this->imageService
                ->read($contents)
                ->crop($width, $height, $x, $y);
        } catch (\RuntimeException $e) {
            return $this->imageTooLargeResponse();
        }

        $this->lfm->setName($target_name)->putContents(
            (string) $this->imageService->encodeByOriginalMediaType($image, $original->mimeType())
        );

        $this->lfm->thumb(false)->generateThumbnail($target_name);

        event(new ImageWasCropped($target_path));

        return parent::$success_response;
    }

    public function getNewCropImage()
    {
        return $this->getCropImage(false);
    }
}
