<?php

namespace UniSharp\LaravelFilemanager\Controllers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use UniSharp\LaravelFilemanager\LfmUploadValidator;
use UniSharp\LaravelFilemanager\Events\FolderIsRenaming;
use UniSharp\LaravelFilemanager\Events\FolderWasRenamed;
use UniSharp\LaravelFilemanager\Events\FileIsRenaming;
use UniSharp\LaravelFilemanager\Events\FileWasRenamed;
use UniSharp\LaravelFilemanager\Events\ImageIsRenaming;
use UniSharp\LaravelFilemanager\Events\ImageWasRenamed;

class RenameController extends LfmController
{
    public function getRename()
    {
        $old_name = $this->requireItemName($this->helper->input('file'));
        $new_name = $this->helper->input('new_name');

        if (!is_null($new_name) && !is_string($new_name)) {
            abort(400);
        }

        $file = $this->lfm->setName($old_name);

        if (!Storage::disk($this->helper->config('disk'))->exists($file->path('storage'))) {
            abort(404);
        }

        $old_file = $this->lfm->pretty($old_name);

        $is_directory = $file->isDirectory();

        if ($new_name === null || trim($new_name) === '') {
            if ($is_directory) {
                return response()->json(parent::error('folder-name'), 400);
            } else {
                return response()->json(parent::error('file-name'), 400);
            }
        }

        if ($is_directory && config('lfm.alphanumeric_directory')) {
            if (config('lfm.convert_to_alphanumeric')) {
                $new_name = Str::slug($new_name);
            }

            if (preg_match('/[^\w\-_]/i', $new_name)) {
                return parent::error('folder-alnum');
            }
        } elseif (!$is_directory && config('lfm.alphanumeric_filename')) {
            // Remove extension for checks to alphanum characters
            $extension = $old_file->extension();
            if ($extension) {
                $new_name = str_replace('.' . $extension, '', $new_name);
            }

            if (config('lfm.convert_to_alphanumeric')) {
                $new_name = Str::slug($new_name);
            }

            if (preg_match('/[^\w\-_]/i', $new_name)) {
                return parent::error('file-alnum');
            }

            $new_name .= ($extension) ? '.' . $extension : null;
        }

        // Renaming must not be a way around the upload rules,
        // e.g. uploading "a.gif" and renaming it to "a.php" or "a.php.gif".
        if (!$is_directory && LfmUploadValidator::hasExecutableInnerExtension($new_name)) {
            return response()->json(parent::error('invalid-extension'), 400);
        }

        if (!$is_directory) {
            $old_extension = strtolower((string) $old_file->extension());
            $new_extension = strtolower((string) pathinfo($new_name, PATHINFO_EXTENSION));

            if ($new_extension !== $old_extension
                && !$this->newExtensionIsAllowed($old_file, $new_extension)
            ) {
                return response()->json(parent::error('invalid-extension'), 400);
            }
        }

        if ($this->lfm->setName($new_name)->exists()
            || ($is_directory && $new_name === $this->helper->getThumbFolderName())
        ) {
            return parent::error('rename');
        }

        $new_path = $this->lfm->setName($new_name)->path('absolute');

        if ($is_directory) {
            event(new FolderIsRenaming($old_file->path(), $new_path));
        } else {
            event(new FileIsRenaming($old_file->path(), $new_path));
            event(new ImageIsRenaming($old_file->path(), $new_path));
        }

        $old_path = $old_file->path();

        $has_thumb = $old_file->hasThumb();

        // A cloud disk may refuse to move a folder (it is only a key prefix
        // there): report that instead of a success that changed nothing.
        if ($this->lfm->thumb(false)->setName($old_name)->move($this->lfm->setName($new_name)) === false) {
            return response()->json(parent::error('other') . $old_name, 500);
        }

        // After the file itself: a failed rename keeps its thumbnail.
        if ($has_thumb) {
            $this->lfm->setName($old_name)->thumb()
                ->move($this->lfm->setName($new_name)->thumb());
        }

        if ($is_directory) {
            event(new FolderWasRenamed($old_path, $new_path));
        } else {
            event(new FileWasRenamed($old_path, $new_path));
            event(new ImageWasRenamed($old_path, $new_path));
        }

        return parent::$success_response;
    }

    /**
     * Extensions a browser may run as script or render as a page when the
     * file is served from the same site, so a renamed text file could
     * become stored XSS.
     */
    private const RENDERABLE_EXTENSIONS = [
        'xml', 'xht', 'xhtml', 'xsl', 'xslt', 'svg', 'svgz', 'js', 'mjs', 'css', 'swf',
    ];

    /**
     * A new extension must pass the upload rules and fit the real content
     * of the file: e.g. a text file cannot become "a.xml" or "a.js".
     */
    private function newExtensionIsAllowed($file, $extension)
    {
        if (!LfmUploadValidator::isAllowedExtension($extension, config('lfm.disallowed_extensions', []))) {
            return false;
        }

        $mime_type = (string) $file->mimeType();

        if (in_array($mime_type, (array) config('lfm.disallowed_mimetypes', ['text/x-php', 'text/html']), true)) {
            return false;
        }

        if (config('lfm.should_validate_mime', false)
            && !in_array($mime_type, $this->helper->availableMimeTypes(), true)
        ) {
            return false;
        }

        if (config('lfm.should_validate_extension_matches_mime', false)
            || in_array($extension, self::RENDERABLE_EXTENSIONS, true)
        ) {
            return in_array($extension, LfmUploadValidator::extensionsForMimeType($mime_type), true);
        }

        return true;
    }
}
