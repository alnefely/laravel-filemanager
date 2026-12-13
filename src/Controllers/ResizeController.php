<?php

namespace UniSharp\LaravelFilemanager\Controllers;

use UniSharp\LaravelFilemanager\Services\ImageService;
use UniSharp\LaravelFilemanager\Events\ImageIsResizing;
use UniSharp\LaravelFilemanager\Events\ImageWasResized;

class ResizeController extends LfmController
{
    private ImageService $imageService;

    public function __construct(ImageService $imageService)
    {
        $this->imageService = $imageService;
        parent::__construct();
    }

    /**
     * Dipsplay image for resizing.
     *
     * @return mixed
     */
    public function getResize()
    {
        $ratio = 1.0;
        $image = $this->requireItemName(request('img'));

        if (!$this->lfm->setName($image)->exists()) {
            abort(404);
        }

        // Read the size from the file header: no need to decode the whole image.
        $dimensions = $this->imageService->dimensionsFromString((string) $this->lfm->setName($image)->get());

        if ($dimensions === null) {
            abort(415);
        }

        [$original_width, $original_height] = $dimensions;

        $scaled = false;

        // FIXME size should be configurable
        if ($original_width > 600) {
            $ratio = 600 / $original_width;
            $width = $original_width * $ratio;
            $height = $original_height * $ratio;
            $scaled = true;
        } else {
            $width = $original_width;
            $height = $original_height;
        }

        if ($height > 400) {
            $ratio = 400 / $original_height;
            $width = $original_width * $ratio;
            $height = $original_height * $ratio;
            $scaled = true;
        }

        return view('laravel-filemanager::resize')
            ->with('img', $this->lfm->pretty($image))
            ->with('height', number_format($height, 0))
            ->with('width', $width)
            ->with('original_height', $original_height)
            ->with('original_width', $original_width)
            ->with('scaled', $scaled)
            ->with('ratio', $ratio);
    }

    public function performResize($overWrite = true)
    {
        $image_name = $this->requireItemName(request('img'));

        if (!$this->lfm->setName($image_name)->exists()) {
            abort(404);
        }

        $target_name = $overWrite ? $image_name : $this->suffixedName($image_name, '_resized_' . time());
        $image_path = $this->lfm->setName($image_name)->path('absolute');
        $target_path = $this->lfm->setName($target_name)->path('absolute');

        // Very large sizes would use all the server memory.
        $max = $this->maxImageDimension();
        $width = $this->clamp(request('dataWidth'), 1, $max);
        $height = $this->clamp(request('dataHeight'), 1, $max);

        $original = $this->lfm->pretty($image_name);

        if ($response = $this->rejectNonImage($original)) {
            return $response;
        }

        $contents = (string) $original->get();

        if ($response = $this->rejectTooManyPixels($width, $height, $contents)) {
            return $response;
        }

        event(new ImageIsResizing($image_path));

        try {
            $image = $this->imageService
                ->read($contents)
                ->resize($width, $height);
        } catch (\RuntimeException $e) {
            return $this->imageTooLargeResponse();
        }

        $this->lfm->setName($target_name)->putContents(
            (string) $this->imageService->encodeByOriginalMediaType($image, $original->mimeType())
        );

        $this->lfm->thumb(false)->generateThumbnail($target_name);

        event(new ImageWasResized($target_path));

        return parent::$success_response;
    }

    public function performResizeNew()
    {
        return $this->performResize(false);
    }
}
