#!/bin/sh
set -eu

php /var/www/html/bin/init-db.php

exec docker-php-entrypoint "$@"
