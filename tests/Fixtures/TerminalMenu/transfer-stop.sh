#!/bin/sh
# Runs the transfer's step behind a screen that is left with Esc at once, with a step that takes a second and then
# writes moved; writes to the file result whether the step still ran once the screen had closed.
set -u

main() {
    local folder bundle status=0
    bundle=$HOME/bundle
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX")
    mkdir -p "$bundle"
    printf 'printf "$$" > "%s/tool"\nsleep 1\n: > "%s/moved"\n' "$HOME" "$HOME" > "$bundle/project-tools.sh"
    JOURNAL_BUNDLE=$bundle
    # shellcheck disable=SC1091
    . "$RELEASE/domain/Projects/resources/terminal/lib/transfer-files.sh"
    run_behind_screen moving "$folder" send || status=$?
    printf 'status=%s cancelled=%s\n' "$status" "$(test -f "$folder/cancelled" && printf yes || printf no)" > "$HOME/result"
    printf 'still_runs=%s\n' "$(is_tool_running && printf yes || printf no)" >> "$HOME/result"
}

# Whether the step was started and has not ended.
is_tool_running() {
    [ -s "$HOME/tool" ] && kill -0 "$(cat "$HOME/tool")" 2> /dev/null
}

# Esc on the step's screen.
run_one_screen() {
    return 1
}

is_work_finished() {
    return 1
}

show_line() {
    :
}

print_text() {
    printf '%s' "$1"
}

main "$@"
