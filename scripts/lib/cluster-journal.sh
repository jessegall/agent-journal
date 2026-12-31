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

# Runs a command for at most the given seconds and lets what it prints through; fails when it did not end by itself or
# failed: run_within <seconds> <command> [argument...]
run_within() {
    local seconds=$1 worker watcher status=0
    shift
    "$@" < /dev/null &
    worker=$!
    (
        sleep "$seconds"
        stop_at_once "$worker"
    ) > /dev/null 2>&1 < /dev/null &
    watcher=$!
    wait "$worker" 2> /dev/null || status=$?
    stop_at_once "$watcher"
    wait "$watcher" 2> /dev/null || :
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

# Prints what work the journal says runs, asking again for a minute while it gives no answer, as its name service may
# just have started again. Fails with the last error when the minute is over.
ask_running_work() {
    local answer deadline
    deadline=$(($(date +%s) + ${JOURNAL_ANSWER_RETRY_SECONDS:-60}))
    while ! answer=$(run_limited "$APP_ANSWER_SECONDS" with_errors run_in_app php artisan journal:running-work); do
        [ "$(date +%s)" -lt "$deadline" ] || { printf '%s' "$answer"; return 1; }
        sleep 5
    done
    printf '%s' "$answer"
}

# Runs the migrations in a new container of the new image, and again when they did not reach the database or met a change
# of the running journal.
migrate_in_new_container() {
    local tries=1 status output
    while :; do
        status=0
        output=$(docker compose run --rm app php artisan migrate --force 2>&1) || status=$?
        printf '%s\n' "$output"
        [ "$status" -ne 0 ] || return 0
        case $output in *'SQLSTATE[08'* | *'SQLSTATE[40'*) ;; *) return "$status" ;; esac
        [ "$tries" -lt 3 ] || return "$status"
        tries=$((tries + 1))
        sleep 5
    done
}

# Runs the migrations of the new release while the journal serves, and again when they met a change of the running one:
# those that are done stay done. The command given runs what follows it in the new release:
#   migrate_beside_running_journal <command...>
migrate_beside_running_journal() {
    local tries=1 status output
    while :; do
        status=0
        output=$("$@" php artisan migrate --force 2>&1) || status=$?
        printf '%s\n' "$output"
        [ "$status" -ne 0 ] || return 0
        case $output in *'SQLSTATE[40'*) ;; *) return "$status" ;; esac
        [ "$tries" -lt 5 ] || return "$status"
        tries=$((tries + 1))
    done
}

# Runs the command without keeping what it prints, so a long one is never cut off.
quietly() {
    "$@" > /dev/null 2>&1
}

# The pods that wait because a disk is full, a pod and the names of its containers a line:
#   list_pods_without_disk <namespace>
list_pods_without_disk() {
    local tab pod containers message template
    tab=$(printf '\t')
    template='{{range .items}}{{$pod := .metadata.name}}{{$names := ""}}{{range .spec.containers}}{{$names = printf "%s %s" $names .name}}{{end}}'
    template=$template'{{range .status.conditions}}{{if eq .type "PodScheduled"}}{{if eq .status "False"}}{{$pod}}{{"\t"}}{{$names}}{{"\t"}}{{.message}}{{"\n"}}{{end}}{{end}}{{end}}{{end}}'
    kubectl --request-timeout=15s -n "$1" get pods --field-selector=status.phase=Pending -o go-template="$template" 2> /dev/null |
        while IFS=$tab read -r pod containers message; do
            case $message in
                *disk-pressure* | *ephemeral-storage*) printf '%s %s\n' "$pod" "${containers# }" ;;
            esac
        done
}

# Whether the journal of the folder runs in a Kubernetes cluster.
runs_in_cluster() {
    local line
    [ -r "$1/.env" ] || return 1
    # Asked every round of the service on the machine, so the shell reads the file itself.
    while IFS= read -r line || [ -n "$line" ]; do
        [ "$line" != 'JOURNAL_PLACE=cluster' ] || return 0
    done < "$1/.env"
    return 1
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

# Runs a program beside the database of the journal in the current folder: run_in_database <command...>
run_in_database() {
    if runs_in_cluster .; then
        kubectl -n "$(print_journal_namespace .)" exec -i postgres-0 -- "$@"
    else
        docker compose exec -T postgres "$@"
    fi
}

# The user that may do everything in that database.
read_database_admin() {
    if runs_in_cluster .; then printf 'postgres\n'; else read_database_user; fi
}

# The user that owns its tables, which in a cluster is not the one the journal reads and writes with.
read_database_owner() {
    if runs_in_cluster .; then printf 'journal_migrate\n'; else read_database_user; fi
}
