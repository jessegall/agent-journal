#!/bin/sh
# Shared by update.sh and the updater: reaching the journal that belongs to this folder, in Compose or in a cluster.
#   . scripts/lib/settings.sh; . scripts/lib/cluster-journal.sh

# How long the journal's app may take to answer, and to hand over what an update copies from it.
APP_ANSWER_SECONDS=${JOURNAL_APP_ANSWER_SECONDS:-30}
APP_COPY_SECONDS=${JOURNAL_APP_ANSWER_SECONDS:-600}

# The most bytes taken of what a command in the app prints.
MOST_ANSWER_BYTES=4096

# Runs a command for at most the given seconds, reading what it is given on standard input, and prints at most the first
# 4,096 bytes it printed; fails when it did not end by itself or failed. A Mac has no timeout command.
#   run_limited <seconds> <command> [argument...]
run_limited() {
    local seconds=$1 folder worker reader watcher status=0
    shift
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal-answer.XXXXXX") || return 1
    mkfifo "$folder/pipe" || {
        rm -rf "$folder"
        return 1
    }
    head -c "$MOST_ANSWER_BYTES" < "$folder/pipe" > "$folder/answer" 2> /dev/null &
    reader=$!
    # A command in the background reads nothing unless its input is named.
    { "$@" <&3 3<&- > "$folder/pipe" 2> /dev/null & } 3<&0
    worker=$!
    (
        sleep "$seconds"
        stop_at_once "$worker"
        sleep 1
        stop_at_once "$reader"
    ) > /dev/null 2>&1 < /dev/null &
    watcher=$!
    wait "$worker" 2> /dev/null || status=$?
    wait "$reader" 2> /dev/null || :
    stop_at_once "$watcher"
    wait "$watcher" 2> /dev/null || :
    # An answer cut off at the most bytes ends its writer, which is an answer still.
    [ "$(wc -c < "$folder/answer")" -lt "$MOST_ANSWER_BYTES" ] || status=0
    cat "$folder/answer"
    rm -rf "$folder"
    return "$status"
}

# Ends a process with every program it started.
stop_at_once() {
    local child
    for child in $(pgrep -P "$1" 2> /dev/null); do
        stop_at_once "$child"
    done
    kill -9 "$1" 2> /dev/null || :
}

# Runs the command with what it prints as an error among its output.
with_errors() {
    "$@" 2>&1
}

# Runs the command without keeping what it prints, so a long one is never cut off.
quietly() {
    "$@" > /dev/null 2>&1
}

# Whether the journal of the folder runs in a Kubernetes cluster.
runs_in_cluster() {
    grep -qx 'JOURNAL_PLACE=cluster' "$1/.env" 2> /dev/null
}

# Points kubectl at the cluster of the journal in the folder, with k3s's own configuration in the private folder given when
# there is no other; fails when kubectl now names another cluster, or none that answers.
connect_to_cluster() {
    use_k3s_config "$2"
    [ "$(current_cluster)" = "$(read_setting JOURNAL_CLUSTER "$1")" ]
}

# The namespace of the journal in the folder.
print_journal_namespace() {
    read_setting JOURNAL_NAMESPACE "$1"
}

# Runs a command in the app of the journal in the current folder.
run_in_app() {
    if runs_in_cluster .; then
        kubectl -n "$(print_journal_namespace .)" exec -i journal-0 -c app -- "$@"
    else
        docker compose exec -T app "$@"
    fi
}

# Copies the releases of plugins that only the running app holds to the uploads volume: keep_plugin_releases <release>.
# A journal whose app does not run holds nothing that can be copied.
keep_plugin_releases() {
    ! run_limited "$APP_COPY_SECONDS" quietly run_in_app sh -s < "$1/scripts/lib/keep-plugin-releases.sh" || return 0
    ! run_limited "$APP_ANSWER_SECONDS" run_in_app true > /dev/null || return 1
    print_text update.releases_unreachable >&2
}
