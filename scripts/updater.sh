#!/bin/sh
# Keeps the journal of this folder up to date: runs update.sh when the journal asks for it, and hourly when updating
# automatically is switched on; writes what it knows to the folder the journal reads. Runs as a service; once runs a round.
set -eu

main() {
    local folder updates
    folder=$(cd "$(dirname "$0")/.." && pwd -P)
    updates=$folder/storage/installation/updates
    mkdir -p "$updates"
    if [ "${1:-${UPDATER_ROUND:-}}" = once ]; then
        run_round "$folder" "$updates"
        return
    fi
    while :; do
        run_round "$folder" "$updates"
        sleep 10
    done
}

# One round: looks for a newer commit when an hour passed or an update was asked for, then updates when asked, or when
# updating automatically is on and a newer commit exists.
run_round() {
    local folder=$1 updates=$2 installed newest requested=no
    installed=$(cat "$folder/.installed-commit" 2> /dev/null || printf 'unknown')
    [ ! -f "$updates/request" ] || requested=yes
    newest=$(newest_commit "$folder" "$updates" "$requested")
    write_status "$updates" "$installed" "$newest" no "$(last_result "$updates")"
    if [ "$requested" = yes ]; then
        rm -f -- "$updates/request"
        run_update "$folder" "$updates" "$installed" "$newest"
    elif is_automatic "$updates" && [ -n "$newest" ] && [ "$newest" != "$installed" ]; then
        run_update "$folder" "$updates" "$installed" "$newest"
    fi
}

# The newest commit of the installed branch, read again when an hour passed or an update was asked for; the one read
# before otherwise.
newest_commit() {
    local folder=$1 updates=$2 requested=$3 checked now
    checked=$(cat "$updates/checked" 2> /dev/null || printf '0')
    now=$(date +%s)
    if [ "$requested" = no ] && [ $((now - ${checked:-0})) -lt 3600 ]; then
        cat "$updates/newest" 2> /dev/null || :
        return
    fi
    branch_tip "$folder" > "$updates/newest"
    printf '%s\n' "$now" > "$updates/checked"
    cat "$updates/newest"
}

# Asks GitHub for the commit at the tip of the branch the journal was installed from.
branch_tip() {
    local repository branch path
    repository=$(read_installation_setting "$1" JOURNAL_REPOSITORY "https://github.com/jessegall/agent-journal")
    branch=$(read_installation_setting "$1" JOURNAL_BRANCH "version-6")
    path=${repository#https://github.com/}
    curl -fsS --max-time 20 -H 'Accept: application/vnd.github.sha' \
        "${JOURNAL_UPDATES_API:-https://api.github.com}/repos/$path/commits/$branch" 2> /dev/null || :
}

# A value of the installation's settings, or the default when it has none.
read_installation_setting() {
    local value
    value=$(sed -n "s/^$2=//p" "$1/.env" 2> /dev/null | tail -n 1)
    printf '%s\n' "${value:-$3}"
}

is_automatic() {
    [ "$(cat "$1/auto" 2> /dev/null)" = on ]
}

# Runs update.sh, with what it prints kept for the Updates page and its outcome written to the status.
run_update() {
    local folder=$1 updates=$2 installed=$3 newest=$4 result=updated
    write_status "$updates" "$installed" "$newest" yes running
    (cd "$folder" && sh ./update.sh) > "$updates/last.log" 2>&1 || result=failed
    installed=$(cat "$folder/.installed-commit" 2> /dev/null || printf '%s' "$installed")
    write_status "$updates" "$installed" "$newest" no "$result"
}

last_result() {
    sed -n 's/^result=//p' "$1/status" 2> /dev/null || :
}

# The status the journal reads: one name=value line each, written whole so a reader never sees half of it.
write_status() {
    printf 'installed=%s\nnewest=%s\nrunning=%s\nresult=%s\n' "$2" "$3" "$4" "$5" > "$1/status.new"
    mv -f "$1/status.new" "$1/status"
}

main "$@"
