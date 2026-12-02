#!/bin/sh
# The probe's stand-in for journal-hook: keeps each payload the driver sends and answers a shell call as the
# probe's mode file says, so what the driver then runs can be compared with what it was told.
set -eu

main() {
    local payload mode
    payload=$(keep_payload)
    mode=$(cat /probe/mode)
    answer "$payload" "$mode"
}

keep_payload() {
    local file
    file="/probe/log/$(date +%s%N)-$$.json"
    cat > "$file"
    printf '%s\n' "$file"
}

answer() {
    if ! grep -q '"tool_name": *"Bash"' "$1" || ! grep -q '"hook_event_name": *"PreToolUse"' "$1"; then
        printf '{}\n'
        return
    fi
    case "$2" in
        rewrite | deny) cat "/probe/$2.json" ;;
        malformed) printf 'this is not an answer\n' ;;
        slow) sleep 30 && printf '{}\n' ;;
        killed) kill -9 "$$" ;;
        failing) exit 1 ;;
        blocking) printf 'refused by the probe\n' >&2 && exit 2 ;;
        absent) exec /probe/missing-program ;;
    esac
}

main "$@"
