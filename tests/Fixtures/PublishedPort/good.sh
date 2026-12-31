#!/bin/sh
set -eu

docker run --detach --publish "127.0.0.1:$port:80" caddy
docker run -p 127.0.0.1:8080:80 caddy
set_setting APP_BIND 0.0.0.0
if [ "$(print_door_answer "$folder")" = open ]; then
    MACHINE_CONNECT_IPV4="$address" docker compose up -d machine-connect
fi
