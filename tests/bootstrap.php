<?php

require __DIR__ . '/../vendor/autoload.php';

// The package runs inside a Laravel app, where the framework defines these
// helpers. The unit tests only load the illuminate components, so give the
// tests simple stand-ins that return the translation key.
if (!function_exists('trans')) {
    function trans($key = null, $replace = [], $locale = null)
    {
        return $key;
    }
}

if (!function_exists('config')) {
    function config($key = null, $default = null)
    {
        return $default;
    }
}
