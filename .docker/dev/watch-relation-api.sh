#!/bin/sh
# Regenerates relation traits in the development app when somebody edits a model. A change that comes from a commit, such
# as an update, already has its traits with it.
set -eu

. "$(dirname "$0")/lib/watch-files.sh"

QUIET_SECONDS=${RELATION_QUIET_SECONDS:-1}

list_model_checksums() {
    local folder
    for folder in app/*/Models domain/*/src/Models; do
        [ -d "$folder" ] || continue
        find "$folder" -type f -name '*.php' ! -path '*/Concerns/Api/*' -exec cksum {} +
    done | LC_ALL=C sort
}

record_models() {
    list_model_checksums > "$1"
}

detect_model_changes() {
    [ "$(list_model_checksums)" != "$(cat "$1")" ]
}

# Whether every model is as its last commit has it; without Git nobody can tell.
are_models_committed() {
    local changed
    changed=$(git -c safe.directory='*' status --porcelain --untracked-files=all -- app domain 2> /dev/null) || return 1
    ! printf '%s\n' "$changed" | grep '/Models/' | grep -qv '/Concerns/Api/'
}

# Without a time limit, as a busy machine takes longer. One that fails waits for the next edit, and never starts over.
regenerate() {
    php -d max_execution_time=0 tools/refactor relation-api --apply || :
}

main() {
    local stamp pending is_first
    stamp=$(mktemp)
    pending=$(mktemp)
    is_first=yes
    trap 'rm -f "$stamp" "$pending"' EXIT
    trap 'exit 0' TERM INT

    while true; do
        if [ "$is_first" = yes ] || detect_model_changes "$stamp"; then
            wait_for_quiet detect_model_changes record_models "$pending"
            are_models_committed || regenerate
            cp "$pending" "$stamp"
            is_first=no
        fi

        sleep "${RELATION_POLL_SECONDS:-1}"
    done
}

main "$@"
