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

    public function exceedsPixelLimit(?array $dimensions): bool
    {
        $max = $this->maxPixels();

        return $max !== null && $dimensions !== null && $dimensions[0] * $dimensions[1] > $max;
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

    public function read($source)
    {
        if (is_string($source)) {
            $this->ensureWithinPixelLimit($this->dimensionsFromString($source));
        }

        if (method_exists($this->imageManager, 'decode')) {
            return $this->imageManager->decode($source);
        }

        return $this->imageManager->read($source);
    }

    public function decode($source)
    {
        return $this->read($source);
    }

    public function decodePath($path)
    {
        $this->ensureWithinPixelLimit($this->dimensionsFromPath((string) $path));

        if (method_exists($this->imageManager, 'decodePath')) {
            return $this->imageManager->decodePath($path);
        }

        return $this->imageManager->read((string) $path);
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
