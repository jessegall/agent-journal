#!/bin/sh
# Writes down what the database, the cache, the containers and the machine of a trial journal counted until now, each in a
# file of its own, which WorkReadings.php reads:
#   read-work.sh <name of its containers> <folder>
set -eu

HERE=$(cd "$(dirname "$0")" && pwd)

main() {
    mkdir -p "$2"
    read_containers "$1" > "$2/containers.txt"
    read_cache "$1" > "$2/cache.txt"
    read_database "$1" > "$2/database.json"
}

read_database() {
    docker exec -i "$1-postgres-1" psql --username journal --dbname journal --tuples-only --no-align --quiet \
        < "$HERE/read-database.sql"
}

read_cache() {
    docker exec "$1-redis-1" sh -c 'redis-cli info commandstats && redis-cli info stats'
}

# What the kernel counted for each container, under the name of its service. One that has no shell stays out.
read_containers() {
    docker ps --filter "label=com.docker.compose.project=$1" \
        --format '{{.Names}} {{.Label "com.docker.compose.service"}}' |
        while read -r container service; do
            echo "== $service"
            # A program that ends meanwhile, or that belongs to another user, has nothing to read.
            docker exec "$container" sh -c '
                cd /sys/fs/cgroup
                echo "memory.peak $(cat memory.peak)"
                echo "pids.peak $(cat pids.peak)"
                cat cpu.stat io.stat /proc/net/dev /proc/stat /proc/[0-9]*/io
            ' < /dev/null 2> /dev/null || :
        done
}

main "$@"
