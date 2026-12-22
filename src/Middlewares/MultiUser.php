<?php

namespace UniSharp\LaravelFilemanager\Middlewares;

use Closure;
use UniSharp\LaravelFilemanager\Lfm;

class MultiUser
{
    private $helper;

    public function __construct()
    {
        $this->helper = app(Lfm::class);
    }

    public function handle($request, Closure $next)
    {
        $private_folders = $this->helper->allowMultiUser();

        // No private folder for this user and no shared folder to use instead.
        if ($private_folders
            && ! $this->helper->usesSharedFolderOnly()
            && ! $this->helper->hasUsableUserFolder()
        ) {
            abort(403);
        }

        $previous_dir = $request->input('working_dir');

        if ($previous_dir === null || (is_string($previous_dir) && trim($previous_dir, '/') === '')) {
            // No folder or the top level ("/"): open the user's own folder, or
            // the shared folder when that is the only one available.
            $request->merge(['working_dir' => $this->helper->getRootFolder()]);
        } elseif ($private_folders && (! is_string($previous_dir) || ! $this->validDir($previous_dir))) {
            // A folder outside the user's own and shared folders.
            abort(403);
        }

        return $next($request);
    }

    private function validDir($previous_dir)
    {
        // Checks folder boundaries ("/1" must not match "/10") and rejects "..".
        return $this->helper->isWorkingDirAllowed($previous_dir);
    }
}
