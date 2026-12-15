#!/bin/sh
# Runs the transfer's step behind a screen that is left with Esc at once, with a step that takes a second and then
# writes moved; writes what was there right after the screen closed, and a second later, to the file result.
set -u

main() {
    local folder bundle status=0
    bundle=$HOME/bundle
    folder=$(mktemp -d)
    mkdir -p "$bundle"
    printf 'sleep 1\n: > "%s/moved"\n' "$HOME" > "$bundle/project-tools.sh"
    JOURNAL_BUNDLE=$bundle
    # shellcheck disable=SC1091
    . "$RELEASE/resources/terminal/lib/transfer-files.sh"
    run_behind_screen moving "$folder" send || status=$?
    printf 'status=%s cancelled=%s\n' "$status" "$(test -f "$folder/cancelled" && printf yes || printf no)" > "$HOME/result"
    sleep 1.5
    printf 'moved_later=%s\n' "$(test -f "$HOME/moved" && printf yes || printf no)" >> "$HOME/result"
}

# Esc on the step's screen.
screen_run() {
    return 1
}

tell_finished() {
    return 1
}

text_of() {
    printf '%s' "$1"
}

main "$@"
