<?php

namespace UniSharp\LaravelFilemanager;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Mime\MimeTypes;
use UniSharp\LaravelFilemanager\Exceptions\DuplicateFileNameException;
use UniSharp\LaravelFilemanager\Exceptions\EmptyFileException;
use UniSharp\LaravelFilemanager\Exceptions\ExcutableFileException;
use UniSharp\LaravelFilemanager\Exceptions\FileFailedToUploadException;
use UniSharp\LaravelFilemanager\Exceptions\FileSizeExceedConfigurationMaximumException;
use UniSharp\LaravelFilemanager\Exceptions\FileSizeExceedIniMaximumException;
use UniSharp\LaravelFilemanager\Exceptions\InvalidExtensionException;
use UniSharp\LaravelFilemanager\Exceptions\InvalidMimeTypeException;
use UniSharp\LaravelFilemanager\LfmPath;

// test: ./vendor/bin/phpunit tests/LfmUploadValidatorTest.php --testdox
class LfmUploadValidator
{
    private $file;

    public function __construct(UploadedFile $file)
    {
        // if (! $file instanceof UploadedFile) {
        //     throw new \Exception(trans(self::PACKAGE_NAME . '::lfm.error-instance'));
        // }

        $this->file = $file;
    }

    // public function hasContent()
    // {
    //     if (empty($this->file)) {
    //         throw new EmptyFileException();
    //     }

    //     return $this;
    // }

    public function sizeLowerThanIniMaximum()
    {
        if ($this->file->getError() == UPLOAD_ERR_INI_SIZE) {
            throw new FileSizeExceedIniMaximumException();
        }

        return $this;
    }

    public function uploadWasSuccessful()
    {
        if ($this->file->getError() != UPLOAD_ERR_OK) {
            throw new FileFailedToUploadException($this->file->getError());
        }

        return $this;
    }

    public function nameIsNotDuplicate($new_file_name, LfmPath $lfm_path)
    {
        if ($lfm_path->setName($new_file_name)->exists()) {
            throw new DuplicateFileNameException();
        }

        return $this;
    }

    public function mimetypeIsNotExcutable($excutable_mimetypes)
    {
        $mimetype = $this->file->getMimeType();

        if (in_array($mimetype, $excutable_mimetypes)) {
            throw new ExcutableFileException();
        }

        return $this;
    }

    public function extensionIsNotExcutable()
    {
        if (static::isExecutableExtension($this->file->getClientOriginalExtension())
            || static::hasExecutableInnerExtension($this->file->getClientOriginalName())
        ) {
            throw new ExcutableFileException();
        }

        return $this;
    }

    /**
     * Extensions that a web server may run as code or serve as a web page.
     */
    public static function isExecutableExtension($extension)
    {
        $extension = strtolower((string) $extension);

        // phar/pht are run by PHP on common Apache setups, htm is served as
        // text/html, and .htaccess / .user.ini can change server behaviour.
        $excutable_extensions = ['php', 'html', 'htm', 'phar', 'pht', 'htaccess', 'ini'];

        if (in_array($extension, $excutable_extensions)) {
            return true;
        }

        if (strpos($extension, 'php') === 0) {
            return true;
        }

        if (preg_match('/[a-z]html?/', $extension) > 0) {
            return true;
        }

        return false;
    }

    /**
     * "shell.php.gif": some Apache setups run a file as PHP when any of its
     * extensions is .php, so no part of the name may be an executable one.
     */
    public static function hasExecutableInnerExtension($name)
    {
        $segments = explode('.', (string) $name);
        array_shift($segments); // the part before the first dot is the name itself

        foreach ($segments as $segment) {
            if ($segment !== '' && static::isExecutableExtension(trim($segment))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Same rules as an upload: not empty, letters and digits only,
     * not executable and not in the disallowed list.
     */
    public static function isAllowedExtension($extension, $disallowed_extensions = [])
    {
        $extension = strtolower((string) $extension);

        return $extension !== ''
            && preg_match('/[^a-z0-9]/', $extension) === 0
            && !static::isExecutableExtension($extension)
            && !in_array($extension, (array) $disallowed_extensions);
    }

    /**
     * The extension must be one of the extensions known for the detected
     * file type, e.g. a file detected as image/png must end in .png.
     */
    public function extensionMatchesMimeType()
    {
        $extension = strtolower($this->file->getClientOriginalExtension());
        $mimetype = $this->file->getMimeType();

        if (!in_array($extension, static::extensionsForMimeType($mimetype), true)) {
            throw new InvalidExtensionException();
        }

        return $this;
    }

    public static function extensionsForMimeType($mimetype)
    {
        $extensions = MimeTypes::getDefault()->getExtensions((string) $mimetype);

        // Detection can be less specific than the real format.
        $aliases = [
            // plain text is detected for many text formats
            'text/plain' => ['csv', 'md', 'json'],
            // Office/OpenDocument files are zip archives
            'application/zip' => ['docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp'],
            'image/pjpeg' => ['jpg', 'jpeg', 'jpe', 'jfif'],
        ];

        return array_values(array_unique(array_merge($extensions, $aliases[$mimetype] ?? [])));
    }

    public function mimeTypeIsValid($available_mime_types)
    {
        $mimetype = $this->file->getMimeType();

        if (false === in_array($mimetype, $available_mime_types)) {
            throw new InvalidMimeTypeException($mimetype);
        }

        return $this;
    }

    public function extensionIsValid($disallowed_extensions)
    {
        $extension = strtolower($this->file->getClientOriginalExtension());

        if ($extension === '') {
            throw new InvalidExtensionException();
        }

        if (preg_match('/[^a-zA-Z0-9]/', $extension) > 0) {
            throw new InvalidExtensionException();
        }

        if (in_array($extension, $disallowed_extensions)) {
            throw new InvalidExtensionException();
        }

        return $this;
    }

    public function sizeIsLowerThanConfiguredMaximum($max_size_in_kb)
    {
        // size to kb unit is needed
        $file_size_in_kb = $this->file->getSize() / 1000;

        if ($file_size_in_kb > $max_size_in_kb) {
            throw new FileSizeExceedConfigurationMaximumException($file_size_in_kb);
        }

        return $this;
    }
}
