# Keeps an open screen as the journal has it now, and shows it offline while the journal does not answer.

# The journal answers before anything is asked of it; while it does not, the offline screen offers to try again.
wait_for_journal() {
    local values
    is_journal_reachable "$1" && return 0
    if ! has_menu_terminal; then
        print_text launcher.unreached address "$1" reason "$(reach_failure "$1")" >&2
        exit 1
    fi
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
    print_offline_names > "$values"
    if ! run_held_menu offer_retry "$1" "$values"; then
        rm -f -- "$values"
        exit 1
    fi
    rm -f -- "$values"
}

# The offline screen until the journal answers; ends with 1 when it is left.
offer_retry() {
    until is_journal_reachable "$1"; do
        run_screen "$JOURNAL_BUNDLE/offline/journal-offline.json" "$2" || return 1
    done
}

# The journal ended the chat while the driver ran, such as when its agent was deleted: the disconnected screen offers to
# reconnect, which starts the journal command again, or to go on with the driver without the journal.
offer_reconnect() {
    local values status=0 RECONNECT_DRIVER=$1
    has_menu_terminal || return 0
    keep_work_folder
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 0
    print_offline_names > "$values"
    run_held_menu run_screen "$JOURNAL_BUNDLE/offline/disconnected.json" "$values" || status=$?
    rm -f -- "$values"
    [ "$status" -eq 0 ] || return 0
    remove_work_folder
    exec sh "$JOURNAL_BUNDLE/launcher.sh"
}

# Without the journal on the disconnected screen: the driver starts again in the project on its own.
action_work_without_journal() {
    cd "$JOURNAL_PROJECT_ROOT" || return 1
    release_menu
    remove_work_folder
    exec "$RECONNECT_DRIVER"
}

# Reads the open screen again every two seconds, one request at a time: a new screen replaces it and keeps what was typed,
# no answer shows it offline until the journal is back, and a refused key or a screen that is gone ends it.
refresh_screen() {
    local origin=$1 key=$2 folder=$3 path wait=2 reads=0 status counted
    while :; do
        wait_or_retry "$folder" "$wait"
        path=$(HOME=/dev/null jq -r '.refreshAddress // ""' "$folder/screen.json" 2> /dev/null)
        [ -n "$path" ] || path=$(HOME=/dev/null jq -r '.refreshAddress // ""' "$folder/good.json")
        [ -n "$path" ] || return 0
        wait=2
        status=0
        counted=$(count_choices "$folder")
        fetch_screen "$origin" "$key" "$path" "$folder/fresh.json" 5 automatic || status=$?
        reads=$((reads + 1))
        case "$status" in
            0)
                cp "$folder/fresh.json" "$folder/good.new"
                if replace_screen "$folder/fresh.json" "$folder/screen.json" "$counted"; then
                    mv "$folder/good.new" "$folder/good.json"
                else
                    rm -f -- "$folder/good.new"
                fi
                ;;
            5) wait=$(cat "$folder/fresh.json.wait") ;;
            2 | 3 | 4)
                HOME=/dev/null jq -n --argjson ended "$status" '{finished: "yes", ended: $ended}' > "$folder/values.json.new"
                mv "$folder/values.json.new" "$folder/values.json"
                return 0
                ;;
            *) replace_with_offline_screen "$folder" "$counted" ;;
        esac
        HOME=/dev/null jq -n --argjson read "$reads" '{read: $read}' > "$folder/values.json.new"
        mv "$folder/values.json.new" "$folder/values.json"
    done
}

# Waits the seconds given, or less when Try again was chosen.
wait_or_retry() {
    local waited=0
    while [ "$waited" -lt "$2" ]; do
        if [ -f "$1/retry" ]; then
            rm -f -- "$1/retry"
            return 0
        fi
        sleep 1
        waited=$((waited + 1))
    done
}

# The names the offline screen shows: the journal's name as it was installed, or else its folder's, and the project's
# folder.
print_offline_names() {
    local journal
    journal=$(sed -n 's/^APP_NAME="\{0,1\}\([^"]*\)"\{0,1\}$/\1/p' "$JOURNAL_SERVER_FOLDER/.env" 2> /dev/null)
    HOME=/dev/null jq -n -c --arg journal "${journal:-${JOURNAL_SERVER_FOLDER##*/}}" --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" \
        '{journal: $journal, project: $project}'
}

# The open screen becomes the offline screen, which keeps its progress and offers Try again and Quit; a count of choices
# seen before drops it when a choice was made since.
replace_with_offline_screen() {
    local names offline
    names=$(print_offline_names)
    offline=$(HOME=/dev/null jq --argjson state "$names" -f "$JOURNAL_BUNDLE/screen-fill.jq" "$JOURNAL_BUNDLE/offline/journal-offline.json") ||
        return 0
    HOME=/dev/null jq --argjson offline "$offline" -f "$JOURNAL_BUNDLE/screen-offline.jq" "$1/good.json" > "$1/offline.json" &&
        replace_screen "$1/offline.json" "$1/screen.json" "${2:-}"
}

# The key goes only to the confirmed journal; over plain HTTP to another machine it goes too, with a warning that it
# travels unencrypted, as a journal reached at its server's IP address has no certificate.
require_safe_origin() {
    case "$1" in
        https://* | http://127.0.0.1 | http://127.0.0.1:* | http://localhost | http://localhost:* | 'http://[::1]' | 'http://[::1]:'*) ;;
        *) print_text launcher.plain_http address "$1" >&2 ;;
    esac
}

# The first screen's address missing means the journal is older than this command.
stop_for_first_screen() {
    [ "$1" != 3 ] || stop_screen "$(print_text launcher.screen_missing)"
    stop_for_screen "$1"
}

# Says why a screen cannot be shown, from what fetch_screen ended with.
stop_for_screen() {
    case "$1" in
        2) stop_screen "$(print_text launcher.unlinked)" ;;
        3) stop_screen "$(print_text launcher.gone)" ;;
        4) stop_screen "$(print_text launcher.screen_unknown)" ;;
        6) stop_screen "$(print_text launcher.address_unfollowed)" ;;
        *) stop_screen "$(print_text launcher.screen_unsent)" ;;
    esac
}

stop_screen() {
    printf 'journal: %s.\n' "$1" >&2
    exit 1
}

is_journal_reachable() {
    ask_curl --fail --max-time 10 --output /dev/null "$1/up" < /dev/null
}

# Why the journal did not answer: the HTTP status it gave, or the error number of curl.
reach_failure() {
    local status code=0
    status=$(ask_curl --max-time 10 --output /dev/null --write-out '%{http_code}' "$1/up" < /dev/null) || code=$?
    if [ "$code" -ne 0 ]; then
        printf 'curl error %s' "$code"
    else
        printf 'HTTP %s' "$status"
    fi
}
