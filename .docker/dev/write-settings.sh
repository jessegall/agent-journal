#!/bin/sh
# Writes the settings of a journal you develop in this folder: a name in Docker, ports and an address range that no other
# journal on this machine has, and keys of its own. So it runs beside them, and shares no data with them.
#   sh .docker/dev/write-settings.sh
set -eu

# The ports tried, each for the pages and the three behind it for Vite, the database and Redis.
FIRST_PORTS='54700 56700 57700 58700 59700'

main() {
    local folder port
    folder=$(cd "$(dirname "$0")/../.." && pwd -P)
    cd "$folder"
    if [ -e .env ]; then
        echo "This journal has its settings already, in .env." >&2
        exit 1
    fi
    load_libraries
    port=$(find_free_ports) || {
        echo "Every port this looked at is in use: $FIRST_PORTS." >&2
        exit 1
    }
    write_settings "$folder" "$port"
    echo "This journal is $(read_setting COMPOSE_PROJECT_NAME) in Docker. Once it runs, open $(read_setting APP_URL)"
}

load_libraries() {
    . resources/terminal/lib/texts.sh
    . scripts/lib/settings.sh
    . scripts/lib/random.sh
    . scripts/lib/lock.sh
    . scripts/lib/networks.sh
    . scripts/lib/ports.sh
    . scripts/lib/installation.sh
}

# The first of the ports that is free with the three behind it.
find_free_ports() {
    local port
    for port in $FIRST_PORTS; do
        ! are_ports_free "$port" || { echo "$port"; return; }
    done
    return 1
}

are_ports_free() {
    local port
    for port in "$1" $(($1 + 1)) $(($1 + 2)) $(($1 + 3)); do
        ! is_port_taken "$port" || return 1
    done
}

write_settings() {
    local folder=$1 port=$2 name
    name=$(name_installation "$folder")
    cp .env.example .env
    set_setting COMPOSE_PROJECT_NAME "$name"
    # A browser shares the cookies of localhost between ports.
    set_setting SESSION_COOKIE "$name-session"
    set_setting APP_KEY "base64:$(random_base64 32)"
    set_setting APP_URL "http://localhost:$port"
    set_setting APP_PORT "$port"
    write_play_port
    set_setting VITE_PORT $((port + 1))
    set_setting FORWARD_DB_PORT $((port + 2))
    set_setting FORWARD_REDIS_PORT $((port + 3))
    set_setting REVERB_APP_ID "$(random_hex 4)"
    set_setting REVERB_APP_KEY "$(random_hex 16)"
    set_setting REVERB_APP_SECRET "$(random_hex 16)"
    [ -e .credentials.env ] || write_credentials_key
    write_agents_network || {
        rm -f .env
        exit 1
    }
}

main "$@"
