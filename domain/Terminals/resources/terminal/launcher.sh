#!/bin/sh
# Registers a terminal chat with the chosen server and starts it in the project, with its private home kept in the
# user's own state folder, outside every checkout.
set +x
set -u

. "$JOURNAL_BUNDLE/lib/menu.sh"
. "$JOURNAL_BUNDLE/lib/client-update.sh"
. "$JOURNAL_BUNDLE/lib/connection-check.sh"
. "$JOURNAL_BUNDLE/lib/screen-requests.sh"
. "$JOURNAL_BUNDLE/lib/switch-key.sh"
. "$JOURNAL_BUNDLE/lib/transfer-files.sh"
. "$JOURNAL_BUNDLE/lib/agent-guides.sh"
. "$JOURNAL_BUNDLE/lib/headless.sh"

# The addresses of the start screen, the folder's conversations and its files, shown on their own.
START_SCREEN=/terminal/menus/v1/start
CHATS_SCREEN=/terminal/menus/v1/chats
FILES_SCREEN='/terminal/menus/v1/project-files?alone=yes'

main() {
    local origin key driver token session given_model given_effort values start chosen address reply status
    local JOURNAL_ORIGIN JOURNAL_SCREEN_KEY
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    # The journal's screens a choice leads to are read from here, with the folder's key.
    JOURNAL_ORIGIN=$origin
    JOURNAL_SCREEN_KEY=$(cat "$JOURNAL_SERVER_FOLDER/key")
    if [ "${1:-}" = tools ]; then
        shift
        [ "$#" -eq 0 ] || exec sh "$JOURNAL_BUNDLE/project-tools.sh" "$@"
        keep_work_folder
        open_project_files "$origin" "$(cat "$JOURNAL_SERVER_FOLDER/key")"
        exit $?
    fi
    if [ "${1:-}" = agents ]; then
        shift
        exec sh "$JOURNAL_BUNDLE/agents.sh" "$@"
    fi
    if [ "${1:-}" = panic ]; then
        report_panic
        exit $?
    fi
    # Without a work folder of its own, which goes when this ends while the subagents it started go on.
    if [ "${1:-}" = subagents ]; then
        start_waiting_subagents "$origin"
        exit $?
    fi
    keep_work_folder
    remove_journal_skills "$JOURNAL_PROJECT_ROOT" "$(read_project_guides)" ignored
    if [ "${1:-}" = subagent ]; then
        start_subagent "$origin"
    fi
    if [ "${1:-}" = settings ]; then
        open_settings
        exit $?
    fi
    if [ "${1:-}" = switch-key ]; then
        sh "$JOURNAL_BUNDLE/switch-key.sh"
        exit $?
    fi

    key=$(cat "$JOURNAL_SERVER_FOLDER/key")
    print_old_link_notice
    wait_for_journal "$origin"
    renew_client "$origin" "$key" "$@"
    if [ "${1:-}" = chat ]; then
        shift
        continue_named_chat "$origin" "$key" "$@"
    fi
    driver=
    case "${1:-}" in
        '' | -* | resume) ;;
        *) driver=$1 && shift ;;
    esac
    if is_continuation "$@"; then
        continue_latest_chat "$origin" "$key" "$driver" "$@"
    fi
    given_model=$(read_argument --model "$@")
    given_effort=$(read_argument --effort "$@")
    address=$(start_address "$driver" "$given_model" "$given_effort" '' "$(skip_given "$@")" "$(default_name)" "$(git_given)")
    if has_menu_terminal; then
        chosen=$(run_held_menu show_start_screen "$origin" "$key" "$address") || exit $?
    else
        chosen=$(read_start_values "$origin" "$key" "$address" "$driver" "$given_model" "$given_effort") || exit $?
    fi
    refuse_shared_connection
    offer_leftover_logins_removal
    start=$(make_secret | cut -c1-24)
    while :; do
        session=$(start_value "$chosen" session)
        if [ -n "$session" ]; then
            start_driver "$origin" "$chosen" "$(start_value "$chosen" token)" "$@"
        fi
        values=$(build_chat_values "$chosen") || exit 1
        token=$(make_secret)
        reply=$(register_chat "$origin" "$key" "$token" "$start" "$values") && break
        has_menu_terminal || stop_unregistered
        chosen=$(run_held_menu show_start_screen "$origin" "$key" "$(start_address_again "$values")") || exit $?
    done
    values=$(printf '%s\n' "$values" "$reply" | jq -sc '.[0] + .[1]') || stop_unregistered
    open_new_chat "$values"
    start_driver "$origin" "$values" "$token" "$@"
}

# The hook of the agent's shell line starts the panic, before the journal is asked anything; this only says whether it did.
report_panic() {
    if [ -n "$(find "$JOURNAL_SERVER_FOLDER/panics" -type f -mmin -1 2> /dev/null)" ]; then
        print_text launcher.panic
        return 0
    fi
    print_text launcher.no_panic >&2
    return 2
}

# A folder linked before the client was installed runs the launcher the journal serves, which holds no repository file;
# one line says how to move it to the installed client.
print_old_link_notice() {
    [ -f "$JOURNAL_BUNDLE/repository" ] && return 0
    print_text launcher.old_link >&2
}

# The journal answers before anything is asked of it; while it does not, the offline screen offers to try again.
wait_for_journal() {
    local values
    is_journal_reachable "$1" && return 0
    if ! has_menu_terminal; then
        print_text launcher.unreached address "$1" reason "$(reach_failure "$1")" >&2
        exit 1
    fi
    values=$(mktemp) || exit 1
    print_offline_names > "$values"
    if ! run_held_menu offer_retry "$1" "$values"; then
        rm -f -- "$values"
        exit 1
    fi
    rm -f -- "$values"
}

# The journal ended the chat while the driver ran, such as when its agent was deleted: the disconnected screen offers to
# reconnect, which starts the journal command again, or to go on with the driver without the journal.
offer_reconnect() {
    local values status=0 RECONNECT_DRIVER=$1
    has_menu_terminal || return 0
    keep_work_folder
    values=$(mktemp) || return 0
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

# The offline screen until the journal answers; ends with 1 when it is left.
offer_retry() {
    until is_journal_reachable "$1"; do
        run_screen "$JOURNAL_BUNDLE/offline/journal-offline.json" "$2" || return 1
    done
}

# The start screen the journal sends for this folder, checked before it is drawn and read again while it is open; a row
# opens its list, and Start prints the chosen driver, account, model and effort as JSON. Without a user at the terminal
# nothing is shown or printed.
show_start_screen() {
    local origin=$1 key=$2 address=$3 folder refresher status posted START_FOLDER
    has_menu_terminal || return 0
    require_safe_origin "$origin"
    folder=$(mktemp -d) || exit 1
    fetch_screen "$origin" "$key" "$address" "$folder/screen.json" 20 || stop_for_first_screen "$?"
    cp "$folder/screen.json" "$folder/good.json"
    printf '{"read":0}\n' > "$folder/values.json"
    START_FOLDER=$folder
    refresh_screen "$origin" "$key" "$folder" &
    refresher=$!
    while :; do
        status=0
        run_screen "$folder/screen.json" "$folder/values.json" || status=$?
        [ "$status" -ne 0 ] || status=$(jq -r '.ended // 0' "$folder/values.json")
        if [ "$status" != 0 ] || [ -s "$folder/continued" ]; then
            break
        fi
        posted=0
        post_start "$origin" "$key" "$folder" || posted=$?
        case "$posted" in
            0)
                print_start_values "$folder"
                break
                ;;
            7) show_refused_start "$folder" ;;
            2 | 4) status=$posted && break ;;
            *) show_offline "$folder" ;;
        esac
    done
    kill "$refresher" 2> /dev/null
    if [ -s "$folder/continued" ]; then
        cat "$folder/continued"
        rm -rf -- "$folder"
        return 0
    fi
    rm -rf -- "$folder"
    [ "$status" = 0 ] || end_start_screen "$status"
}

# Sends Start with the values of the screen the user saw, not of one read since.
post_start() {
    local folder=$3 saw=$3/values.json.seen made=$3/start.json
    [ -f "$saw" ] || printf '{}\n' > "$saw"
    rm -f -- "$folder/action.json"
    jq --slurpfile seen "$saw" '($seen[0] // {}) as $saw | if $saw | has("revision") then .values = $saw else . end' \
        "$folder/screen.json" > "$made" || return 1
    post_choice "$1" "$2" "$START_SCREEN" start start "$made" "$folder/action.json" "$folder/values.json.typed"
}

# The values the journal answered Start with, with the earlier session the chat carries on when one was chosen.
print_start_values() {
    local resumed
    resumed=$(cat "$1/resumed" 2> /dev/null || :)
    jq -c --arg resumed "$resumed" '.values + (if $resumed == "" then {} else {resume: $resumed} end)' "$1/action.json"
}

# The start screen the journal answered a refused start with, such as the changed choices with their notice, is shown in
# its place with what was typed kept; without one the screen stays as it was.
show_refused_start() {
    [ -f "$1/action.json" ] || return 0
    keep_typed_fields "$1/action.json" "$1/values.json.typed"
    replace_screen "$1/action.json" "$1/screen.json"
    cp "$1/screen.json" "$1/good.json"
}


# A start screen that ends without a start: Esc and leaving it end quietly, any other end says why.
end_start_screen() {
    case "$1" in
        1 | 130) return 130 ;;
        *) stop_for_screen "$1" ;;
    esac
}

# The earlier conversations of this folder; a chosen one goes on here once its owner allows it on the project page.
# Prints its values with the new run's session and token as JSON, or nothing when none was chosen.
continue_chat() {
    local origin=$1 key=$2 folder status=0 CHATS_FOLDER
    folder=$(mktemp -d) || return 1
    CHATS_FOLDER=$folder
    fetch_screen "$origin" "$key" "$CHATS_SCREEN" "$folder/screen.json" 20 || status=$?
    [ "$status" -ne 0 ] || run_screen "$folder/screen.json" || :
    [ ! -f "$folder/continued" ] || cat "$folder/continued"
    rm -rf -- "$folder"
}

# Earlier chats on the start screen: the earlier conversations of this folder; one chosen there ends the start screen.
action_continue_conversation() {
    continue_chat "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" > "$START_FOLDER/continued" || :
    [ -s "$START_FOLDER/continued" ] || return 3
}

# S on the start screen: the chosen driver's earlier sessions of this folder. One that ran in a chat goes on in that chat,
# as journal chat <id> does; one that never did, or whose chat is deleted, is carried on by the chat that starts at once.
action_resume_session() {
    local driver session run status=0
    driver=$(jq -r '.values.driver // empty' "$START_FOLDER/screen.json")
    load_driver "$driver" || return 3
    session=$(choose_driver_session "$driver") || return 3
    run=$(find_session_run "$JOURNAL_PROJECT_ROOT" "$session") || run=
    if [ -n "$run" ]; then
        MISSING_CHAT_IS_QUIET=yes go_on_with_chat "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" "$run" "$START_FOLDER" \
            > "$START_FOLDER/continued" || status=$?
        [ "$status" -ne 0 ] || return 0
        rm -f -- "$START_FOLDER/continued"
        [ "$status" -eq 4 ] || return 3
    fi
    printf '%s\n' "$session" > "$START_FOLDER/resumed"
}

# Prints the session chosen on the driver's list of its earlier sessions of this folder; nothing when none was chosen or
# the driver keeps none.
choose_driver_session() {
    local folder choice=
    load_driver "$1" || return 1
    command -v list_driver_sessions > /dev/null || return 1
    folder=$(mktemp -d) || return 1
    if list_driver_sessions "$JOURNAL_PROJECT_ROOT" > "$folder/values.json"; then
        cp "$JOURNAL_BUNDLE/offline/driver-sessions.json" "$folder/screen.json"
        choice=$(run_one_screen "$folder/screen.json" "$folder/values.json" < /dev/tty 2> /dev/tty) || choice=
    fi
    rm -rf -- "$folder"
    printf '%s\n' "$choice" | jq -er '.key | select(. != null and . != "")'
}

# A conversation chosen on the list goes on here once the journal and its owner allow it, and the list ends.
action_continue_chat() {
    go_on_with_chat "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" "$(action_value "$1" chat)" "$CHATS_FOLDER" \
        > "$CHATS_FOLDER/continued" || return 3
}

# Try again on the start screen reads it again at once; anywhere else it goes on, as the library's own does.
action_try_again() {
    [ -n "${START_FOLDER:-}" ] || return 0
    : > "$START_FOLDER/retry"
    return 3
}

# Sends or gets the project's files from the files tab, and keeps the tab.
action_start_transfer() {
    move_files "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" "$(action_value "$1" direction)"
    return 3
}

# Goes on with the chat once the journal and its owner allow it; prints its values with the new run's session, its way
# of waking the driver and its token.
go_on_with_chat() {
    local origin=$1 key=$2 chat=$3 folder=$4
    request_continuation "$origin" "$key" "$chat" "$folder" || return $?
    wait_for_owner "$origin" "$key" "$chat" "$folder" || return 1
    jq -c --slurpfile run "$folder/run.json" --arg token "$(cat "$folder/token")" \
        '.values + {session: $run[0].session, driverLabel: $run[0].driverLabel,
            deliveryMethod: $run[0].deliveryMethod, token: $token}' "$folder/continue.json"
}

# journal chat <id>: the chat with that id, as its page names it, goes on at once without the start screen.
continue_named_chat() {
    local origin=$1 key=$2 chat=${3:-} folder chosen
    case "$chat" in
        '' | *[!0-9A-Za-z]*) print_text launcher.chat_unnamed >&2 && exit 1 ;;
    esac
    shift 3
    folder=$(mktemp -d) || exit 1
    chosen=$(go_on_with_chat "$origin" "$key" "$chat" "$folder") || chosen=
    rm -rf -- "$folder"
    [ -n "$chosen" ] || exit 1
    refuse_shared_connection
    start_driver "$origin" "$chosen" "$(start_value "$chosen" token)" "$@"
}

# journal --continue or journal resume --last, with either driver's spelling: the newest chat of this folder, on the
# driver named or else on the one it ran on, goes on at once without the start screen. When none can, one line says
# so and the start screen opens.
is_continuation() {
    [ "${1:-}" = resume ] && [ "${2:-}" = --last ] && return 0
    while [ "$#" -gt 0 ]; do
        case "$1" in
            --) return 1 ;;
            --continue | -c) return 0 ;;
        esac
        shift
    done
    return 1
}

continue_latest_chat() {
    local origin=$1 key=$2 driver=$3 folder chat chosen=
    shift 3
    folder=$(mktemp -d) || return 0
    if fetch_screen "$origin" "$key" "$(build_chats_address "$driver")" "$folder/screen.json" 20; then
        chat=$(jq -r '[.sections[] | select(.type == "list") | .items[]][0].key // ""' "$folder/screen.json")
        [ -z "$chat" ] || chosen=$(go_on_with_chat "$origin" "$key" "$chat" "$folder") || chosen=
    fi
    rm -rf -- "$folder"
    if [ -n "$chosen" ]; then
        refuse_shared_connection
        start_driver "$origin" "$chosen" "$(start_value "$chosen" token)" "$@"
    fi
    print_text launcher.nothing_to_continue >&2
}

# The address of the folder's chats, only those of the driver when one is named.
build_chats_address() {
    printf '%s\n' "$CHATS_SCREEN" | jq -rR --arg driver "$1" --arg model '' --arg effort '' --arg notice '' \
        -f "$JOURNAL_BUNDLE/screen-address.jq"
}

# Asks the journal to let this terminal go on with the chat; a refusal, such as a chat open in another terminal, is
# shown until Esc. A chat that is gone ends with 4, and shows nothing for a caller that goes on without it.
request_continuation() {
    local origin=$1 key=$2 chat=$3 folder=$4 status
    status=$(printf 'header = "Authorization: Bearer %s"\n' "$key" | curl -q --config - --silent --max-time 20 \
        --max-filesize 65536 --header 'Accept: application/json' --data-urlencode "machine=$(hostname)" \
        --output "$folder/continue.json" --write-out '%{http_code}' "$origin/terminal/chats/$chat/continue") || status=000
    [ "$status" = 200 ] && return 0
    [ "$status" != 404 ] || [ "${MISSING_CHAT_IS_QUIET:-}" != yes ] || return 4
    show_refusal "$folder/continue.json"
    return 1
}

# Shows the code and where to allow this terminal, and asks the journal every two seconds whether it may go on. Ends
# with 0 once a new run of the chat's agent is bound to it, written to run.json, and with 1 when it was not allowed.
wait_for_owner() {
    local origin=$1 key=$2 chat=$3 folder=$4 poller choice
    make_secret > "$folder/token"
    jq --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" '{code, address, project: $project, started: (now | floor)}' \
        "$folder/continue.json" > "$folder/waiting.json" || return 1
    poll_reconnect "$origin" "$key" "$chat" "$folder" &
    poller=$!
    choice=$(run_one_screen "$JOURNAL_BUNDLE/continue/waiting-for-owner.json" "$folder/waiting.json" < /dev/tty 2> /dev/tty) ||
        choice=
    kill "$poller" 2> /dev/null
    [ "$(printf '%s\n' "$choice" | jq -r '.action // ""' 2> /dev/null)" = finished ] || return 1
    [ "$(jq -r '.ended' "$folder/waiting.json")" = 0 ] && return 0
    show_refusal "$folder/run.json"
    return 1
}

# Asks to go on with the chat until the owner allows it; then ends the waiting screen, with 0 for a run bound to the
# chat and 1 for a refusal.
poll_reconnect() {
    local origin=$1 key=$2 chat=$3 folder=$4 secret version digest status ended
    secret=$(jq -r '.secret' "$folder/continue.json")
    version=$(jq -r '.version' "$folder/continue.json")
    digest=$(sha256_of < "$folder/token")
    while :; do
        sleep 2
        status=$(printf 'header = "Authorization: Bearer %s"\n' "$key" | curl -q --config - --silent --max-time 20 \
            --max-filesize 65536 --header 'Accept: application/json' --data-urlencode "secret=$secret" \
            --data-urlencode "version=$version" --data-urlencode "token_digest=$digest" --output "$folder/run.json" \
            --write-out '%{http_code}' "$origin/terminal/chats/$chat/reconnect") || status=000
        case "$status" in
            202 | 000 | 429 | 503) continue ;;
            200) ended=0 ;;
            *) ended=1 ;;
        esac
        jq --argjson ended "$ended" '. + {finished: "yes", ended: $ended}' "$folder/waiting.json" > "$folder/waiting.new" &&
            mv "$folder/waiting.new" "$folder/waiting.json"
        return 0
    done
}

# Shows the journal's message of a refused request on the failure screen until Esc.
show_refusal() {
    local message
    message=$(jq -r '.message // empty' "$1" 2> /dev/null) || message=
    show_failure "$(print_text launcher.refused_title)" "${message:-$(print_text launcher.continuation_refused)}"
}

# The start screen's address with what was named on the command line, so it opens with that chosen, and with the notice
# it shows, such as a chat that could not be registered.
start_address() {
    printf '%s\n' "$START_SCREEN" | jq -rR --arg driver "$1" --arg model "$2" --arg effort "$3" --arg notice "$4" \
        --arg skip "${5:-}" --arg name "${6:-}" --arg git "${7:-}" -f "$JOURNAL_BUNDLE/screen-address.jq"
}

# The name a new chat has unless one is typed: this folder's name, which is also its project's name.
default_name() {
    basename "$PWD"
}

# yes when this folder lies in a git repository, which offers a separate copy of it.
git_given() {
    git rev-parse --is-inside-work-tree > /dev/null 2>&1 || return 0
    printf 'yes'
}

# on when a flag that skips the driver's permission questions was typed, in the spelling of any driver.
skip_given() {
    local argument
    for argument in "$@"; do
        [ "$argument" = -- ] && return
        if is_skip_flag "$argument"; then
            printf 'on'
            return
        fi
    done
}

# Whether the argument is a driver's flag that skips its permission questions, as the bundle's list names them.
is_skip_flag() {
    grep -qxF -e "$1" "$JOURNAL_BUNDLE/skip-flags"
}

# The start screen again with everything chosen before, saying that the journal did not register the chat.
start_address_again() {
    printf '%s\n' "$START_SCREEN" | jq -rR --argjson values "$1" --arg notice not-registered -f "$JOURNAL_BUNDLE/screen-address.jq"
}

# The files of this folder's project, for journal tools.
open_project_files() {
    local folder status=0
    has_menu_terminal || return 1
    require_safe_origin "$1"
    folder=$(mktemp -d) || return 1
    fetch_screen "$1" "$2" "$FILES_SCREEN" "$folder/screen.json" 20 || status=$?
    [ "$status" -ne 0 ] || run_screen "$folder/screen.json" || :
    rm -rf -- "$folder"
}

# One value the start screen's choices hold, or nothing.
start_value() {
    [ -n "$1" ] || return 0
    printf '%s\n' "$1" | jq -r --arg name "$2" '.[$name] // ""'
}

# Reads the open screen again every two seconds, one request at a time: a new screen replaces it and keeps what was typed,
# no answer shows it offline until the journal is back, and a refused key or a screen that is gone ends it.
refresh_screen() {
    local origin=$1 key=$2 folder=$3 path wait=2 reads=0 status counted
    while :; do
        wait_or_retry "$folder" "$wait"
        path=$(jq -r '.refreshAddress // ""' "$folder/screen.json" 2> /dev/null)
        [ -n "$path" ] || path=$(jq -r '.refreshAddress // ""' "$folder/good.json")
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
                jq -n --argjson ended "$status" '{finished: "yes", ended: $ended}' > "$folder/values.json.new"
                mv "$folder/values.json.new" "$folder/values.json"
                return 0
                ;;
            *) show_offline "$folder" "$counted" ;;
        esac
        jq -n --argjson read "$reads" '{read: $read}' > "$folder/values.json.new"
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
    jq -n -c --arg journal "${journal:-${JOURNAL_SERVER_FOLDER##*/}}" --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" \
        '{journal: $journal, project: $project}'
}

# The open screen becomes the offline screen, which keeps its progress and offers Try again and Quit; a count of choices
# seen before drops it when a choice was made since.
show_offline() {
    local names offline
    names=$(print_offline_names)
    offline=$(jq --argjson state "$names" -f "$JOURNAL_BUNDLE/screen-fill.jq" "$JOURNAL_BUNDLE/offline/journal-offline.json") ||
        return 0
    jq --argjson offline "$offline" -f "$JOURNAL_BUNDLE/screen-offline.jq" "$1/good.json" > "$1/offline.json" &&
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
    curl -q --silent --fail --max-time 10 --output /dev/null "$1/up"
}

# Why the journal did not answer: the HTTP status it gave, or the error number of curl.
reach_failure() {
    local status code=0
    status=$(curl -q --silent --max-time 10 --output /dev/null --write-out '%{http_code}' "$1/up") || code=$?
    if [ "$code" -ne 0 ]; then
        printf 'curl error %s' "$code"
    else
        printf 'HTTP %s' "$status"
    fi
}

# What the start screen would start with, for a start without a user at the terminal; a driver the journal does not
# offer starts nothing.
read_start_values() {
    local origin=$1 key=$2 address=$3 driver=$4 model=$5 effort=$6 file status=0 values
    require_safe_origin "$origin"
    file=$(mktemp) || return 1
    fetch_screen "$origin" "$key" "$address" "$file" 20 || status=$?
    values=$(jq -c '.values' "$file" 2> /dev/null) || values=
    rm -f -- "$file"
    [ "$status" = 0 ] || stop_for_first_screen "$status"
    if [ -n "$driver" ] && [ "$(start_value "$values" driver)" != "$driver" ]; then
        print_text launcher.no_driver driver "$driver" >&2
        return 2
    fi
    # Without a screen nothing else is chosen, so the model and effort given on the command line are used as they are.
    printf '%s\n' "$values" | jq -c --arg model "$model" --arg effort "$effort" \
        'if $model == "" then . else .model = $model end | if $effort == "" then . else .effort = $effort end'
}

# What the chat starts with as JSON: what was chosen, its name, and the options given on the command line, which win.
build_chat_values() {
    printf '%s\n' "$1" | jq -c --arg name "$(default_name)" -f "$JOURNAL_BUNDLE/chat-values.jq"
}

read_argument() {
    local option=$1 argument
    shift
    while [ "$#" -gt 0 ]; do
        argument=$1
        shift
        case "$argument" in
            --) return ;;
            -m) if [ "$option" = --model ]; then printf '%s' "${1:-}"; return; fi ;;
            "$option") printf '%s' "${1:-}"; return ;;
            "$option"=*) printf '%s' "${argument#*=}"; return ;;
        esac
    done
}

make_secret() {
    od -An -N32 -tx1 /dev/urandom | tr -d ' \n'
}

sha256_of() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
}

# Registers the chat with its values and prints its session, its driver's name and its page; the folder key reaches curl on its standard input, and the
# journal keeps only the token's digest. The same start code gives back the one chat.
register_chat() {
    local origin=$1 key=$2 token=$3 start=$4 values=$5 digest terminal reply
    digest=$(printf '%s' "$token" | sha256_of)
    terminal="tty-$(make_secret | cut -c1-8)"
    reply=$({
        printf 'header = "Authorization: Bearer %s"\n' "$key"
        printf '%s\n' "$values" | jq -r -f "$JOURNAL_BUNDLE/curl-values.jq"
    } | curl -q --config - --silent --fail --max-time 20 --data-urlencode "terminal=$terminal" \
        --data-urlencode "token_digest=$digest" --data-urlencode "start=$start" \
        --header "Journal-Typing: $(print_typing_support)" --header 'Accept: application/json' "$origin/terminal/sessions") \
        || return 1
    printf '%s' "$reply" | jq -ec 'select(.session | type == "string" and test("^[0-9a-z]+$")) | {session, driverLabel, deliveryMethod, chatAddress}'
}

stop_unregistered() {
    print_text launcher.unregistered >&2
    exit 1
}

# Starts the driver of a registered chat in its own folder, with its model and effort and its run's token.
start_driver() {
    local origin=$1 values=$2 token=$3 driver config JOURNAL_PROJECT_ROOT=$JOURNAL_PROJECT_ROOT
    shift 3
    if [ "${JOURNAL_HEADLESS:-}" != yes ]; then
        JOURNAL_PROJECT_ROOT=$(prepare_chat_folder "$values") || stop_copy_failed
    fi
    export JOURNAL_PROJECT_ROOT
    cd "$JOURNAL_PROJECT_ROOT" || stop_copy_failed
    driver=$(start_value "$values" driver)
    if ! load_driver "$driver"; then
        print_text launcher.driver_unknown >&2
        exit 1
    fi
    config=$(write_chat_config "$origin" "$(start_value "$values" session)") || stop_unconfigured
    remember_run "$config" "$token" "$(start_value "$values" driverLabel)"
    start_value "$values" deliveryMethod > "$config/delivery-method"
    copy_resumed_session "$config" "$(start_value "$values" resume)"
    if [ "${JOURNAL_HEADLESS:-}" = yes ]; then
        copy_subagent_session "$config" "$(start_value "$values" previousRun)"
    else
        copy_previous_session "$config" "$(start_value "$values" previousRun)"
    fi
    run_driver "$driver" "$config" "$token" "$(start_value "$values" model)" "$(start_value "$values" effort)" \
        "$(start_value "$values" skipFlag)" "$@"
}

# Opens the new chat's page in the browser, unless a page that waits on it, such as New chat, opens it itself.
open_new_chat() {
    local address
    [ "${JOURNAL_PAGE_OPENS_CHAT:-}" = yes ] && return 0
    address=$(start_value "$1" chatAddress)
    [ -z "$address" ] || open_address "$address" || :
}

# The folder the chat runs in: this one, or for a separate copy a git worktree of its own made from the repository's
# current commit, which leaves this folder as it is.
prepare_chat_folder() {
    if [ "$(start_value "$1" folder)" = copy ]; then
        make_copy_folder
    else
        printf '%s\n' "$JOURNAL_PROJECT_ROOT"
    fi
}

# Makes the detached worktree in a folder of the time, named as the project folder is, and prints its path.
make_copy_folder() {
    local parent copy
    parent="$HOME/.local/share/journal/worktrees/$(date +%Y%m%d-%H%M%S)"
    copy="$parent/$(basename "$JOURNAL_PROJECT_ROOT")"
    mkdir -p "$parent" || return 1
    git -C "$JOURNAL_PROJECT_ROOT" worktree add --detach "$copy" HEAD > /dev/null 2>&1 || return 1
    copy_terminal_guides "$JOURNAL_PROJECT_ROOT" "$copy"
    printf '%s\n' "$copy"
}

# Loads the shell file of the driver of that name; fails for a name no driver has.
load_driver() {
    case "$1" in
        '' | *[!0-9a-z-]*) return 1 ;;
    esac
    [ -f "$JOURNAL_BUNDLE/lib/drivers/$1.sh" ] || return 1
    . "$JOURNAL_BUNDLE/lib/drivers/$1.sh"
}

# The earlier session the chat carries on, when one was chosen, is copied where the driver finds it, and its id is kept
# in the chat folder for the driver's start: copy_resumed_session <config> <session id>
copy_resumed_session() {
    [ -n "$2" ] || return 0
    copy_driver_session "$1" "$JOURNAL_PROJECT_ROOT" "$2" || stop_session_missing
    printf '%s\n' "$2" > "$1/resumed"
}

# A chat that goes on carries on the conversation of its last run, when that ran on this machine with a driver that
# resumes sessions; it starts a new one otherwise: copy_previous_session <config> <run>
copy_previous_session() {
    local session
    case "$2" in '' | *[!0-9A-Za-z]*) return 0 ;; esac
    command -v copy_run_session > /dev/null || return 0
    session=$(copy_run_session "$1" "$(print_chats_folder)/$2" "$JOURNAL_PROJECT_ROOT") || return 0
    printf '%s\n' "$session" > "$1/resumed"
}

stop_session_missing() {
    print_text launcher.session_missing >&2
    exit 1
}

stop_copy_failed() {
    print_text launcher.copy_failed >&2
    exit 1
}

write_chat_config() (
    local origin=$1 session=$2 homes config
    homes=$(print_chats_folder)
    config="$homes/$session"
    umask 077
    mkdir -p "$homes" && chmod 700 "$homes" || return 1
    mkdir "$config" || return 1
    # The archive keeps no file modes, so the programs the rewritten shell lines run are made runnable here.
    chmod 0755 "$JOURNAL_BUNDLE/bin/journal-command-executor" "$JOURNAL_BUNDLE/programs/docker" || return 1
    prepare_driver "$config" "$origin" || return 1
    printf '%s\n' "$config"
)

# Each chat's home lies in the project's own .journal, under the linked server's folder, which the link keeps out of git.
print_chats_folder() {
    printf '%s/chats\n' "$JOURNAL_SERVER_FOLDER"
}

stop_unconfigured() {
    print_text launcher.unconfigured >&2
    exit 1
}

run_driver() {
    local driver=$1 config=$2 model=$4 effort=$5 skip_flag=$6 remaining argument status first left
    local JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_CONTEXT_USAGE_READER
    JOURNAL_TOKEN=$3
    JOURNAL_ORIGIN_FILE="$JOURNAL_SERVER_FOLDER/origin"
    JOURNAL_CONTEXT_USAGE_READER=$(print_usage_reader)
    shift 6
    export JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_CONTEXT_USAGE_READER
    # The commands of this chat are found by what they leave here; the driver itself is no part of a command.
    JOURNAL_COMMANDS_FOLDER="$config/commands"
    export JOURNAL_COMMANDS_FOLDER
    mkdir -p "$JOURNAL_COMMANDS_FOLDER"
    unset JOURNAL_SEGMENT

    remaining=$#
    first=yes
    while [ "$remaining" -gt 0 ]; do
        argument=$1
        shift
        remaining=$((remaining - 1))
        [ "$argument" = resume ] || first=no
        case "$argument" in
            --model|-m|--effort)
                [ "$remaining" -gt 0 ] || stop_unconfigured
                shift
                remaining=$((remaining - 1))
                ;;
            --model=*|--effort=*) ;;
            --continue|-c) ;;
            resume)
                if [ "$first" = yes ] && [ "$remaining" -gt 0 ] && [ "$1" = --last ]; then
                    shift
                    remaining=$((remaining - 1))
                else
                    set -- "$@" "$argument"
                fi
                ;;
            --)
                set -- "$@" "$argument"
                while [ "$remaining" -gt 0 ]; do
                    argument=$1
                    shift
                    set -- "$@" "$argument"
                    remaining=$((remaining - 1))
                done
                ;;
            *) is_skip_flag "$argument" || set -- "$@" "$argument" ;;
        esac
    done

    # The start screen's switch decides, and the driver gets its own spelling of the flag once.
    [ -z "$skip_flag" ] || set -- "$skip_flag" "$@"
    cd "$JOURNAL_PROJECT_ROOT" || stop_unconfigured
    remove_work_folder
    # Ctrl-C belongs to the driver; a closed terminal or a stop still ends the chat's run.
    trap ':' INT
    trap 'end_left_processes "$config"; forget_run "$config"; end_commands_beside "$config"; end_chat_run; exit 129' \
        HUP TERM
    if [ "${JOURNAL_HEADLESS:-}" = yes ]; then
        run_headless "$driver" "$config" "$model" "$effort" "$@"
        # The copy goes last: only once nothing writes in it any more and the journal knows the subagent ended.
        end_left_processes "$config"
        left=$?
        forget_run "$config"
        sh "$JOURNAL_BUNDLE/end-commands.sh" --ended "$config" > /dev/null 2>&1 || left=1
        end_chat_run "$HEADLESS_FAILURE" && [ "$left" -eq 0 ] && remove_finished_copy
        exit 0
    fi
    run_provider "$config" "$model" "$effort" "$@"
    status=$?
    end_left_processes "$config"
    forget_run "$config"
    end_commands_beside "$config"
    end_chat_run
    if [ -e "$config/disconnected" ]; then
        rm -f -- "$config/disconnected"
        offer_reconnect "$driver"
    fi
    exit "$status"
}

# Ends what the commands of the ended chat left, here and in containers. Docker can take its time, so this command does
# not wait for it, and a terminal that closes does not end it.
end_commands_beside() {
    (
        trap '' HUP INT TERM
        sh "$JOURNAL_BUNDLE/end-commands.sh" --ended "$1" < /dev/null > /dev/null 2>&1 &
    )
}

# The run's token and folder stay in its own chat folder while it runs, so journal settings in another terminal of
# this user can open its settings.
remember_run() (
    umask 077
    printf '%s' "$2" > "$1/token"
    jq -n --arg folder "$JOURNAL_PROJECT_ROOT" --argjson pid "$$" --arg driver "$3" --arg started "$(date '+%H:%M')" \
        '{folder: $folder, pid: $pid, driver: $driver, started: $started}' > "$1/running.json"
)

forget_run() {
    rm -f -- "$1/token" "$1/running.json"
}

# The settings of a conversation running in this folder, for a terminal where F12 cannot show them: the one running,
# or the one chosen when several run.
open_settings() {
    local runs config token
    runs=$(list_running_chats)
    case "$(printf '%s' "$runs" | grep -c .)" in
        0)
            print_text launcher.no_run >&2
            return 1
            ;;
        1) config=$runs ;;
        *) config=$(choose_running_chat "$runs") || return 0 ;;
    esac
    token=$(cat "$config/token") || return 1
    env JOURNAL_TOKEN="$token" JOURNAL_ORIGIN_FILE="$JOURNAL_SERVER_FOLDER/origin" JOURNAL_SWITCH_KEY=off \
        sh "$JOURNAL_BUNDLE/settings-screen.sh"
}

# The chat folders of the conversations that run in this folder now, one to a line.
list_running_chats() {
    local config pid folder
    for config in "$(print_chats_folder)"/*; do
        [ -f "$config/running.json" ] && [ -f "$config/token" ] || continue
        folder=$(jq -r '.folder' "$config/running.json") || continue
        pid=$(jq -r '.pid' "$config/running.json") || continue
        [ "$folder" = "$JOURNAL_PROJECT_ROOT" ] && kill -0 "$pid" 2> /dev/null && printf '%s\n' "$config"
    done
}

# A list of the conversations running here, by when each started; prints the chat folder of the one chosen.
choose_running_chat() {
    local folder choice=
    folder=$(mktemp -d) || return 1
    if write_running_chats "$1" "$folder"; then
        choice=$(run_one_screen "$folder/screen.json" "$folder/values.json" < /dev/tty 2> /dev/tty) || choice=
    fi
    rm -rf -- "$folder"
    printf '%s\n' "$choice" | jq -er '.key | select(. != null and . != "")'
}

# The values of the running conversations screen: the project's name and what each conversation is; the screen itself
# says how a row shows.
write_running_chats() {
    local config
    for config in $1; do
        jq -c --arg key "$config" '{key: $key, driver, started}' "$config/running.json"
    done | jq -s --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" '{project: $project, running: .}' > "$2/values.json" &&
        cp "$JOURNAL_BUNDLE/offline/running-conversations.json" "$2/screen.json"
}

# Runs the driver where the switch key shows its settings over it: under script, which Linux and macOS both have, and
# plainly where it is missing, switching is off or no user is at the terminal.
run_shown() {
    local JOURNAL_SWITCH_KEY
    JOURNAL_SWITCH_KEY=$(switch_key)
    export JOURNAL_SWITCH_KEY
    if ! has_menu_terminal || [ "$JOURNAL_SWITCH_KEY" = off ]; then
        "$@"
        return
    fi
    if command -v script > /dev/null 2>&1; then
        sh "$JOURNAL_BUNDLE/lib/terminal-display.sh" "$@"
        return
    fi
    print_text launcher.settings_elsewhere key "$JOURNAL_SWITCH_KEY" >&2
    "$@"
}

# The run the token was made for ends, so the chat shows offline at once; closing twice does no harm. Of a subagent that
# could not go on its parent is told why. Fails when the journal did not take it: end_chat_run [why]
end_chat_run() {
    local origin
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || return 1
    printf 'header = "Authorization: Bearer %s"\n' "$JOURNAL_TOKEN" | curl -q --config - --silent --fail --max-time 10 \
        --data-urlencode "failure=${1:-}" --output /dev/null "$origin/terminal/sessions/end"
}

main "$@"
