#!/bin/sh
set -e

cat > /var/www/html/php/config.inc.php <<EOF
<?php
define('DB_HOST', '${DB_HOST:-db}');
define('DB_PORT', '3306');
define('DB_USERNAME', '${DB_USERNAME}');
define('DB_PASSWORD', '${DB_PASSWORD}');
EOF

exec docker-php-entrypoint apache2-foreground
