## Steps to contribute
1. Clone [alnefely/laravel-filemanager](https://github.com/alnefely/laravel-filemanager) and create a branch.
1. Link it into a Laravel app with a Composer path repository, so your edits show up immediately:

    ```json
    "repositories": [{ "type": "path", "url": "../laravel-filemanager" }]
    ```

    ```bash
    composer require alnefely/laravel-filemanager:@dev
    ```
1. Edit the code in your clone, run `vendor/bin/phpunit` there, and update `README.md`, `README.ar.md` and `docs/` when behaviour changes.
1. Push the branch and open a pull request to [alnefely/laravel-filemanager](https://github.com/alnefely/laravel-filemanager).
