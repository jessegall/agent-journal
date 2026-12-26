#!/bin/sh
# Looks for a change and writes what it found.

find_change() {
    local changed
    changed=$(git status --porcelain) || return 1
    printf '%s\n' "$changed" | grep -q composer.lock
}

write_result() {
    jq -n --arg name "$1" '{name: $name}' > result.json
    printf '{"isDone": true}' > done.json
    local report
    report=$(jq -cn --argjson code "$1" '{"exitCode": $code}')
    send_result "$(jq -cn --argjson time "$2" '{"at": $time}')"
    send_result "{\"isDone\":true}" "$report"
}

main() {
    find_change
    write_result "$1"
}

main "$@"
