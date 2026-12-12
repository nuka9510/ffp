#!/bin/bash

cd "$(dirname "$0")"

for i in "$@"; do
  case $i in
    --env=*)
    ENV="${i#*=}"
    shift
    ;;
  esac
done

frankenphp php-cli composer.phar dump-autoload
frankenphp run --config Caddyfile --envfile "${ENV:-.env}"