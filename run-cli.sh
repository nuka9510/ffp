#!/bin/bash

cd "$(dirname "$0")"

frankenphp php-cli composer.phar dump-autoload
frankenphp php-cli system/index.php "$@"
