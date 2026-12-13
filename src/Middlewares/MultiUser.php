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
        if ($this->helper->allowFolderType('user')) {
            // Without a usable folder name for this user, "/" would become
            // their private folder: the parent of every user's folder.
            $slug = $this->helper->getUserSlug();
            $slug = is_int($slug) ? (string) $slug : $slug;

            if (!is_string($slug)
                || trim($slug) === ''
                || !$this->helper->isValidItemName($slug)
                || $slug === (string) config('lfm.shared_folder_name')
            ) {
                abort(403);
            }

            $previous_dir = $request->input('working_dir');
            $working_dir = $this->helper->getRootFolder('user');

            if ($previous_dir === null || (is_string($previous_dir) && trim($previous_dir, '/') === '')) {
                // No folder or the top level ("/"): start in the user's own folder.
                $request->merge(compact('working_dir'));
            } elseif (! is_string($previous_dir) || ! $this->validDir($previous_dir)) {
                // A folder outside the user's own and shared folders.
                abort(403);
            }
        }

        return $next($request);
    }

    private function validDir($previous_dir)
    {
        // Checks folder boundaries ("/1" must not match "/10") and rejects "..".
        return $this->helper->isWorkingDirAllowed($previous_dir);
    }
}
