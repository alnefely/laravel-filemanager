<?php

namespace UniSharp\LaravelFilemanager\Exceptions;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Thrown when a file name or working directory from the request could
 * point outside of the allowed folder (for example "../" or "a/b").
 */
class InvalidPathException extends BadRequestHttpException
{
    public function __construct()
    {
        parent::__construct('Invalid file or folder name.');
    }
}
