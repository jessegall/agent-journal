#!/bin/sh
# The updater's loop: every ten seconds it carries out a factory reset the owner asked for, fetches update.sh of the
# branch's newest commit and runs it, then repairs what stopped or failed. A failed step is tried again ten seconds later.
set -u

main() {
    trap 'exit 0' TERM INT
    while :; do
        reset_if_requested
        update_once
        repair_once
        pause
    done
}

# Waiting in the background lets a stop end the loop at once instead of after the pause.
pause() {
    sleep 10 &
    wait $!
}

update_once() {
    local newest fetched
    if [ -e "$JOURNAL_ROOT/.git" ]; then
        update_working_copy
        return
    fi
    newest=$(git ls-remote "$JOURNAL_REPOSITORY" "refs/heads/$JOURNAL_BRANCH" | cut -f1)
    fetched=${JOURNAL_UPDATER_STATE:-/tmp}/update.sh
    if [ -n "$newest" ] && curl -fsSL "$(update_script_url "$newest")" -o "$fetched"; then
        sh "$fetched" || true
    else
        echo "$(date -u +%FT%TZ) could not fetch update.sh of $JOURNAL_BRANCH ($newest)"
    fi
}

# The checkout's own update.sh binds its folders and writes its logs, and stops before installing anything.
update_working_copy() {
    sh "$JOURNAL_ROOT/.docker/updater/update.sh" || true
}

# The installed factory-reset.sh, which does nothing until the owner asks for a factory reset in Settings.
reset_if_requested() {
    sh "$JOURNAL_ROOT/.docker/updater/factory-reset.sh" || true
}

# The installed repair.sh, so a broken push cannot stop the repairing of what runs.
repair_once() {
    sh "$JOURNAL_ROOT/.docker/updater/repair.sh" || true
}

# The script is fetched by commit, never by branch name: a cache can serve a branch's file stale for minutes.
update_script_url() {
    local project=${JOURNAL_REPOSITORY%.git}
    echo "https://raw.githubusercontent.com/${project#https://github.com/}/$1/.docker/updater/update.sh"
}

main "$@"
