#!/bin/sh
# The updater's loop: every ten seconds it fetches update.sh of the branch's newest commit and runs it, then repairs
# what stopped or failed (repair.sh). A failed fetch or run is logged and tried again ten seconds later.
set -u

main() {
    trap 'exit 0' TERM INT
    while :; do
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
    if is_working_copy; then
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

# A git working copy is someone's own checkout: never fetch a commit's script for it.
is_working_copy() {
    [ -e "$JOURNAL_ROOT/.git" ]
}

# The checkout's own update.sh binds its folders and writes its logs, and stops before installing anything.
update_working_copy() {
    sh "$JOURNAL_ROOT/.docker/updater/update.sh" || true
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
