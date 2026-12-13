test:
	vendor/bin/phpunit
	vendor/bin/phpcs --version && echo &&	vendor/bin/phpcs -p --standard=PSR2 --ignore=resources/lang/,resources/views/ src tests
