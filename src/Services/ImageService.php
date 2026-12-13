<?php

namespace UniSharp\LaravelFilemanager\Services;

use Intervention\Image\Interfaces\ImageManagerInterface;

class ImageService
{
    protected ImageManagerInterface $imageManager;

    /**
     * Largest image (width × height) that may be decoded. GD keeps decoded
     * pixels outside PHP's memory_limit, so a small file with huge
     * dimensions could otherwise use gigabytes of memory.
     */
    protected ?int $maxPixels = null;

    public function __construct(ImageManagerInterface $imageManager)
    {
        $this->imageManager = $imageManager;
    }

    public function setMaxPixels(?int $maxPixels): static
    {
        $this->maxPixels = $maxPixels !== null && $maxPixels > 0 ? $maxPixels : null;

        return $this;
    }

    public function maxPixels(): ?int
    {
        if ($this->maxPixels !== null) {
            return $this->maxPixels;
        }

        if (function_exists('app') && app()->bound('config')) {
            $value = (int) config('lfm.max_image_pixels', 50000000);

            return $value > 0 ? $value : null;
        }

        return null;
    }

    /**
     * Width and height read from the file header, without decoding the image.
     *
     * @return array{0:int,1:int}|null
     */
    public function dimensionsFromString(string $contents): ?array
    {
        $size = @getimagesizefromstring($contents);

        return $size ? [(int) $size[0], (int) $size[1]] : null;
    }

    public function dimensionsFromPath(string $path): ?array
    {
        $size = @getimagesize($path);

        return $size ? [(int) $size[0], (int) $size[1]] : null;
    }

    /**
     * Pixels the decoder will allocate: width × height, times the number of
     * frames for an animated GIF (each frame is decoded at full size).
     * Null when the contents are not an image whose size can be read.
     */
    public function pixelCount(string $contents): ?int
    {
        $dimensions = $this->dimensionsFromString($contents);

        if ($dimensions === null) {
            return null;
        }

        $frames = strncmp($contents, 'GIF', 3) === 0 ? max(1, $this->gifFrameCount($contents)) : 1;

        return $dimensions[0] * $dimensions[1] * $frames;
    }

    public function pixelCountFromPath(string $path): ?int
    {
        $contents = @file_get_contents($path);

        return is_string($contents) ? $this->pixelCount($contents) : null;
    }

    /**
     * Count the images in a GIF by walking its blocks, without decoding.
     */
    public function gifFrameCount(string $contents): int
    {
        $length = strlen($contents);

        if ($length < 13) {
            return 0;
        }

        $position = 13;
        $flags = ord($contents[10]);
        if ($flags & 0x80) {
            $position += 3 * (2 << ($flags & 0x07)); // global color table
        }

        $frames = 0;
        while ($position < $length) {
            $block = ord($contents[$position]);

            if ($block === 0x3B) { // trailer
                break;
            }

            if ($block === 0x21) { // extension: label, then data sub-blocks
                $position += 2;
            } elseif ($block === 0x2C) { // image descriptor
                $frames++;
                if ($position + 9 >= $length) {
                    break;
                }
                $local = ord($contents[$position + 9]);
                $position += 10;
                if ($local & 0x80) {
                    $position += 3 * (2 << ($local & 0x07)); // local color table
                }
                $position += 1; // LZW minimum code size
            } else {
                break; // not a valid block: stop counting
            }

            // skip data sub-blocks until the zero-length terminator
            while ($position < $length) {
                $size = ord($contents[$position]);
                $position += 1 + $size;
                if ($size === 0) {
                    break;
                }
            }
        }

        return $frames;
    }

    public function exceedsPixelLimit(?array $dimensions): bool
    {
        return $dimensions !== null && $this->exceedsPixelBudget($dimensions[0] * $dimensions[1]);
    }

    public function exceedsPixelBudget(?int $pixels): bool
    {
        $max = $this->maxPixels();

        return $max !== null && $pixels !== null && $pixels > $max;
    }

    public function ensureWithinPixelLimit(?array $dimensions): void
    {
        if ($this->exceedsPixelLimit($dimensions)) {
            throw new \RuntimeException('The image is larger than the allowed number of pixels.');
        }
    }

    public function optimizeUpload(string $contents, string $mimeType, array $options)
    {
        $image = $this->read($contents);

        $maxWidth = $this->dimension($options['max_width'] ?? null);
        $maxHeight = $this->dimension($options['max_height'] ?? null);

        if ($maxWidth || $maxHeight) {
            $image->scaleDown($maxWidth, $maxHeight);
        }

        $format = $options['format'] ?? null;
        $mimeType = $this->outputMimeType($mimeType, is_string($format) ? $format : null);
        $quality = $this->quality($options['quality'] ?? 85);

        if ($mimeType === 'image/jpeg') {
            return $this->encodeImageByMediaType($image, $mimeType, [
                'progressive' => (bool) ($options['progressive'] ?? true),
                'quality' => $quality,
            ]);
        }

        if (in_array($mimeType, ['image/webp', 'image/avif'])) {
            return $this->encodeImageByMediaType($image, $mimeType, [
                'quality' => $quality,
            ]);
        }

        return $this->encodeImageByMediaType($image, $mimeType);
    }

    /**
     * Decode image bytes. The contents are always treated as binary image
     * data: never as a file path, base64 or data URI (a stored text file
     * could otherwise make the server read any image it can reach).
     */
    public function read($source)
    {
        $source = (string) $source;
        $pixels = $this->pixelCount($source);

        // Fail closed: what can't be measured is not decoded.
        if ($pixels === null) {
            throw new \RuntimeException('The file is not an image that can be read.');
        }

        if ($this->exceedsPixelBudget($pixels)) {
            throw new \RuntimeException('The image is larger than the allowed number of pixels.');
        }

        if (method_exists($this->imageManager, 'decodeBinary')) {
            return $this->imageManager->decodeBinary($source);
        }

        return $this->imageManager->read($source, \Intervention\Image\Decoders\BinaryImageDecoder::class);
    }

    public function decode($source)
    {
        return $this->read($source);
    }

    public function decodePath($path)
    {
        $contents = @file_get_contents((string) $path);

        if (!is_string($contents)) {
            throw new \RuntimeException('The image file can not be read.');
        }

        return $this->read($contents);
    }

    /**
     * Encode the image in the same format as the original file,
     * on both Intervention Image v3 and v4.
     */
    public function encodeByOriginalMediaType($image, string $mimeType)
    {
        if (method_exists($image, 'encodeUsingMediaType')) {
            return $image->encodeUsingMediaType($this->normalizeMimeType($mimeType));
        }

        return $image->encodeByMediaType();
    }

    private function encodeImageByMediaType($image, string $mimeType, array $options = [])
    {
        $this->ensureEncodingSupport($mimeType);

        if (method_exists($image, 'encodeUsingMediaType')) {
            return $image->encodeUsingMediaType($mimeType, ...$options);
        }

        return $image->encodeByMediaType($mimeType, ...$options);
    }

    private function ensureEncodingSupport(string $mimeType): void
    {
        if (! $this->usesGdDriver()) {
            return;
        }

        $requiredFunction = match ($mimeType) {
            'image/webp' => 'imagewebp',
            'image/avif' => 'imageavif',
            default => null,
        };

        if ($requiredFunction !== null && ! function_exists($requiredFunction)) {
            throw new \RuntimeException(
                "Cannot encode {$mimeType} with the GD driver because PHP's {$requiredFunction}() "
                    . 'function is not available.'
            );
        }
    }

    private function usesGdDriver(): bool
    {
        $driver = null;

        if (method_exists($this->imageManager, 'driver')) {
            $driver = $this->imageManager->driver();
        } elseif (isset($this->imageManager->driver)) {
            $driver = $this->imageManager->driver;
        }

        return is_object($driver) && str_contains($driver::class, '\\Drivers\\Gd\\');
    }

    private function dimension($value): ?int
    {
        $value = (int) $value;

        return $value > 0 ? $value : null;
    }

    private function quality($value): int
    {
        if (!is_numeric($value)) {
            return 85;
        }

        return max(0, min(100, (int) $value));
    }

    public function outputMimeType(string $mimeType, ?string $format = null): string
    {
        if (is_string($format) && $format !== '') {
            return match (strtolower($format)) {
                'jpg', 'jpeg', 'image/jpeg' => 'image/jpeg',
                'png', 'image/png' => 'image/png',
                'webp', 'image/webp' => 'image/webp',
                'avif', 'image/avif' => 'image/avif',
                'gif', 'image/gif' => 'image/gif',
                'bmp', 'bitmap', 'image/bmp' => 'image/bmp',
                'tif', 'tiff', 'image/tiff' => 'image/tiff',
                'jp2', 'jpx', 'jpeg2000', 'jpeg 2000', 'image/jp2' => 'image/jp2',
                'heic', 'image/heic' => 'image/heic',
                default => $this->normalizeMimeType($mimeType),
            };
        }

        return $this->normalizeMimeType($mimeType);
    }

    public function extensionForMimeType(string $mimeType): string
    {
        return match ($this->normalizeMimeType($mimeType)) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
            'image/gif' => 'gif',
            'image/bmp' => 'bmp',
            'image/tiff' => 'tiff',
            'image/jp2' => 'jp2',
            'image/heic' => 'heic',
            default => '',
        };
    }

    private function normalizeMimeType(string $mimeType): string
    {
        return $mimeType === 'image/pjpeg' ? 'image/jpeg' : $mimeType;
    }

    /**
     * Dynamically forward method calls to the underlying ImageManagerInterface.
     */
    public function __call(string $method, array $arguments)
    {
        if (method_exists($this->imageManager, $method)) {
            return $this->imageManager->$method(...$arguments);
        }

        throw new \BadMethodCallException("Method {$method} does not exist on ImageService or ImageManagerInterface.");
    }
}
