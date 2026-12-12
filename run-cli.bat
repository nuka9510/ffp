@echo off

cd /d "%~dp0"

frankenphp php-cli composer.phar dump-autoload
frankenphp php-cli system/index.php %*
