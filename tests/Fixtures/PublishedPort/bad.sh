#!/bin/sh
set -eu

# Never write docker run --publish 80:80 here.
docker run --detach --publish 8080:80 caddy
docker run -p "$address:8080:80" caddy
set_setting APP_BIND "$address"
MACHINE_CONNECT_IPV4="$address" docker compose up -d machine-connect
