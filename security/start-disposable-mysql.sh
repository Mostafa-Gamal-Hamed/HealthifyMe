#!/usr/bin/env bash
# Disposable CI database; no persistent credentials or external bind address.
set -euo pipefail
export MYSQL_ROOT_PASSWORD="$(openssl rand -hex 24)"
export MYSQL_PASSWORD="$(openssl rand -hex 24)"
echo "::add-mask::$MYSQL_ROOT_PASSWORD"
echo "::add-mask::$MYSQL_PASSWORD"
echo "DB_PASSWORD=$MYSQL_PASSWORD" >> "$GITHUB_ENV"
docker run -d --name healthifyme-dast-mysql \
  --publish 127.0.0.1:3307:3306 \
  -e MYSQL_ROOT_PASSWORD -e MYSQL_PASSWORD \
  -e MYSQL_DATABASE=healthifyme_dast -e MYSQL_USER=dast_user \
  "$MYSQL_IMAGE" >/dev/null
for i in {1..60}; do
  if docker exec -e MYSQL_PWD="$MYSQL_PASSWORD" healthifyme-dast-mysql \
    mysql -h 127.0.0.1 -u dast_user healthifyme_dast -e 'SELECT 1' >/dev/null 2>&1; then
    echo "Disposable MySQL is ready"
    exit 0
  fi
  sleep 2
done
echo "Disposable MySQL failed to start"
exit 1
