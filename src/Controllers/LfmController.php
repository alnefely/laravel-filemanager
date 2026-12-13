<?php

namespace UniSharp\LaravelFilemanager\Controllers;

use UniSharp\LaravelFilemanager\Lfm;
use UniSharp\LaravelFilemanager\LfmPath;

class LfmController extends Controller
{
    protected static $success_response = 'OK';

    public function __construct()
    {
        $this->applyIniOverrides();
    }

    /**
     * Set up needed functions.
     *
     * @return object|null
     */
    public function __get($var_name)
    {
        if ($var_name === 'lfm') {
            return app(LfmPath::class);
        } elseif ($var_name === 'helper') {
            return app(Lfm::class);
        }
    }

    /**
     * Show the filemanager.
     *
     * @return mixed
     */
    public function show()
    {
        return view('laravel-filemanager::index')
            ->withHelper($this->helper);
    }

    /**
     * Check if any extension or config is missing.
     *
     * @return array
     */
    public function getErrors()
    {
        $arr_errors = [];

        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            array_push($arr_errors, trans('laravel-filemanager::lfm.message-extension_not_found'));
        }

        if (! extension_loaded('exif')) {
            array_push($arr_errors, 'EXIF extension not found.');
        }

        if (! extension_loaded('fileinfo')) {
            array_push($arr_errors, 'Fileinfo extension not found.');
        }

        $mine_config_key = 'lfm.folder_categories.'
            . $this->helper->currentLfmType()
            . '.valid_mime';

        if (! is_array(config($mine_config_key))) {
            array_push($arr_errors, 'Config : ' . $mine_config_key . ' is not a valid array.');
        }

        return $arr_errors;
    }

    /**
     * Overrides settings in php.ini.
     *
     * @return null
     */
    private function applyIniOverrides()
    {
        $overrides = config('lfm.php_ini_overrides', []);

        if ($overrides && is_array($overrides) && count($overrides) === 0) {
            return;
        }

        foreach ($overrides as $key => $value) {
            if ($value && $value != 'false') {
                ini_set($key, $value);
            }
        }
    }

    // TODO: remove this after refactoring RenameController and DeleteController
    /**
     * Largest width or height allowed when cropping or resizing.
     */
    protected function maxImageDimension()
    {
        return max(1, (int) config('lfm.max_image_dimension', 10000));
    }

    /**
     * The output of a crop or resize must stay under the pixel limit.
     */
    protected function rejectTooManyPixels($width, $height, $contents = null)
    {
        $image_service = app(\UniSharp\LaravelFilemanager\Services\ImageService::class);
        $max_pixels = $image_service->maxPixels();

        // Every frame of an animated GIF is processed at the output size.
        $frames = is_string($contents) && strncmp($contents, 'GIF', 3) === 0
            ? max(1, $image_service->gifFrameCount($contents))
            : 1;

        if ($max_pixels !== null && $width * $height * $frames > $max_pixels) {
            return $this->imageTooLargeResponse();
        }

        return null;
    }

    protected function imageTooLargeResponse()
    {
        return response()->json(
            $this->error('image-too-large', ['max' => $this->lfm->maxMegapixels()]),
            422
        );
    }

    /**
     * Item names sent by the browser must be a non-empty string:
     * an empty name would point at the working folder itself.
     */
    protected function requireItemName($name)
    {
        if (!is_string($name) || trim($name) === '') {
            abort(400);
        }

        return $name;
    }

    /**
     * Crop and resize only work on raster images stored in the folder.
     */
    protected function rejectNonImage($item)
    {
        if (!$item->isImage() || in_array($item->mimeType(), ['image/svg+xml', 'image/svg'], true)) {
            return response()->json($this->error('invalid'), 415);
        }

        return null;
    }

    protected function clamp($value, $min, $max)
    {
        return (int) min($max, max($min, round((float) $value)));
    }

    /**
     * "photo.jpg" + "_cropped_1" => "photo_cropped_1.jpg" (also works without an extension).
     */
    protected function suffixedName($name, $suffix)
    {
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = $extension === '' ? $name : substr($name, 0, -(strlen($extension) + 1));

        return $base . $suffix . ($extension === '' ? '' : '.' . $extension);
    }

    protected function error($error_type, $variables = [])
    {
        return trans(Lfm::PACKAGE_NAME . '::lfm.error-' . $error_type, $variables);
    }
}
