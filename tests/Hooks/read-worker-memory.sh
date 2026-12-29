#!/bin/sh
# Reads proportional PHP memory and cgroup usage in an isolated trial container.
set -eu

main() {
    local project
    project=$(docker inspect --format '{{index .Config.Labels "com.docker.compose.project"}}' "$1")
    case $project in ten*-test) ;; *) return 2 ;; esac

    docker exec -i "$1" sh -s <<'SH'
set -eu
main() {
    local map name directory rss pss shmem key bytes ignored total_rss=0 total_pss=0 total_shmem=0
    for map in /proc/[0-9]*/smaps_rollup; do
        directory=${map%/*}
        [ -r "$map" ] && read -r name < "$directory/comm" || continue
        case $name in php*|frankenphp*) ;; *) continue ;; esac
        rss=0
        pss=0
        shmem=0
        while read -r key bytes ignored; do
            case $key in
                Rss:) rss=$bytes ;;
                Pss:) pss=$bytes ;;
                Pss_Shmem:) shmem=$bytes ;;
            esac
        done < "$map" 2>/dev/null || continue
        total_rss=$((total_rss + rss))
        total_pss=$((total_pss + pss))
        total_shmem=$((total_shmem + shmem))
        printf 'pid=%s program=%s rssKiB=%s pssKiB=%s sharedPssKiB=%s\n' \
            "${directory##*/}" "$name" "$rss" "$pss" "$shmem"
    done
    printf 'rssKiB=%s pssKiB=%s sharedPssKiB=%s duplicatedRssKiB=%s\n' \
        "$total_rss" "$total_pss" "$total_shmem" "$((total_rss - total_pss))"
    read -r bytes < /sys/fs/cgroup/memory.current
    printf 'cgroupBytes=%s\n' "$bytes"
}
main "$@"
SH
}

main "$@"
