#!/bin/sh
# Looks for a change and writes what it found.

find_change() {
    git status --porcelain | grep -q composer.lock
    git diff --name-only |
        sort | grep --quiet resources
}

write_result() {
    local name="$1"

    printf '{"name": "%s"}' "$name" > result.txt
    sed "s/NAME/$name/" template.json > result.json
    local report="{\"name\":\"$name\"}"
    send_result "{\"at\":$(date +%s)}"
}

main() {
    find_change
    write_result "$1"
}

main "$@"
