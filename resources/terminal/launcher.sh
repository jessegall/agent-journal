#!/bin/sh
# Registers a terminal chat with the chosen server and starts it in the project, with its private home kept in the
# user's own state folder, outside every checkout.
set +x
set -u

. "$JOURNAL_BUNDLE/lib/menu.sh"
. "$JOURNAL_BUNDLE/lib/connection-check.sh"
. "$JOURNAL_BUNDLE/lib/screen-requests.sh"
. "$JOURNAL_BUNDLE/lib/switch-key.sh"
. "$JOURNAL_BUNDLE/lib/transfer-files.sh"

# The addresses of the start screen, the folder's conversations and its files.
START_SCREEN=/terminal/menus/v1/start
CHATS_SCREEN=/terminal/menus/v1/chats
FILES_SCREEN=/terminal/menus/v1/project-files

main() {
    local origin key program token session given_model given_effort values start chosen address reply status
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    if [ "${1:-}" = tools ]; then
        shift
        [ "$#" -eq 0 ] || exec sh "$JOURNAL_BUNDLE/project-tools.sh" "$@"
        open_project_files "$origin" "$(cat "$JOURNAL_SERVER_FOLDER/key")"
        exit $?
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
    tell_old_link
    wait_for_journal "$origin"
    program=
    case "${1:-}" in
        '' | -* | resume) ;;
        *) program=$1 && shift ;;
    esac
    if asks_continuation "$@"; then
        continue_latest_chat "$origin" "$key" "$program" "$@"
    fi
    given_model=$(option_value --model "$@")
    given_effort=$(option_value --effort "$@")
    address=$(start_address "$program" "$given_model" "$given_effort" '')
    if menu_has_terminal; then
        # The start screens follow each other on one held screen, given back before the program starts.
        menu_hold
        chosen=$(show_start_screen "$origin" "$key" "$address") || {
            status=$?
            menu_release
            exit "$status"
        }
        menu_release
    else
        chosen=$(read_start_values "$origin" "$key" "$address" "$program" "$given_model" "$given_effort") || exit $?
    fi
    refuse_shared_connection
    offer_old_logins_removal
    start=$(make_secret | cut -c1-24)
    while :; do
        session=$(start_value "$chosen" session)
        if [ -n "$session" ]; then
            start_program "$origin" "$chosen" "$(start_value "$chosen" token)" "$@"
        fi
        values=$(chat_values "$chosen") || exit 1
        token=$(make_secret)
        reply=$(register_chat "$origin" "$key" "$token" "$start" "$values") && break
        menu_has_terminal || stop_unregistered
        chosen=$(show_start_screen "$origin" "$key" "$(start_address_again "$values")") || exit $?
    done
    values=$(printf '%s\n' "$values" "$reply" | jq -sc '.[0] + .[1]') || stop_unregistered
    start_program "$origin" "$values" "$token" "$@"
}

# A folder linked before the client was installed runs the launcher the journal serves, which holds no repository file;
# one line says how to move it to the installed client.
tell_old_link() {
    [ -f "$JOURNAL_BUNDLE/repository" ] && return 0
    printf '%s\n' "This folder was linked with an older journal command: link it again from its project page to install the new one." >&2
}

# The journal answers before anything is asked of it; while it does not, the offline screen offers to try again.
wait_for_journal() {
    local values answer
    journal_answers "$1" && return 0
    if ! menu_has_terminal; then
        printf 'journal: the journal at %s could not be reached; nothing was started.\n' "$1" >&2
        exit 1
    fi
    values=$(mktemp) || exit 1
    jq -n --arg journal "${JOURNAL_SERVER_FOLDER##*/}" --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" \
        '{journal: $journal, project: $project}' > "$values"
    until journal_answers "$1"; do
        answer=$(screen_run "$JOURNAL_BUNDLE/offline/journal-offline.json" "$values" < /dev/tty 2> /dev/tty) || answer=
        [ "$(printf '%s\n' "$answer" | jq -r '.key // ""' 2> /dev/null)" = retry ] && continue
        rm -f -- "$values"
        exit 1
    done
    rm -f -- "$values"
}

# The start screen the journal sends for this folder, checked before it is drawn and read again while it is open; a row
# opens its list, and Start prints the chosen program, account, model and effort as JSON. Without a user at the terminal
# nothing is shown or printed.
show_start_screen() {
    local origin=$1 key=$2 address=$3 folder answer chosen refresher continued= status=1
    menu_has_terminal || return 0
    require_safe_origin "$origin"
    folder=$(mktemp -d) || exit 1
    fetch_screen "$origin" "$key" "$address" "$folder/screen.json" 20 || stop_for_first_screen "$?"
    cp "$folder/screen.json" "$folder/good.json"
    printf '{"read":0}\n' > "$folder/values.json"
    refresh_screen "$origin" "$key" "$folder" &
    refresher=$!
    while answer=$(screen_run "$folder/screen.json" "$folder/values.json" < /dev/tty 2> /dev/tty); do
        chosen=$(printf '%s\n' "$answer" | jq -r '(.key // .action) // ""')
        case "$chosen" in
            start) status=0 && break ;;
            program | account | model | effort) choose_on_list "$origin" "$key" "$folder" "$chosen" ;;
            C | c)
                continued=$(continue_chat "$origin" "$key") || continued=
                [ -z "$continued" ] || { status=0 && break; }
                ;;
            retry) : > "$folder/retry" ;;
            quit) break ;;
            finished) status=$(jq -r '.ended' "$folder/values.json") && break ;;
            *) show_tabs "$origin" "$key" "$folder" "$(item_address "$folder/screen.json" "$answer")" ;;
        esac
    done
    kill "$refresher" 2> /dev/null
    if [ -n "$continued" ]; then
        rm -rf -- "$folder"
        printf '%s\n' "$continued"
        return 0
    fi
    [ "$status" = 0 ] && post_choice "$origin" "$key" "$START_SCREEN" start start "$folder/good.json" "$folder/action.json"
    [ "$status" = 0 ] && jq -c '.values' "$folder/action.json"
    rm -rf -- "$folder"
    [ "$status" = 0 ] || stop_for_screen "$status"
}

# A row's list is asked for and shown; the option chosen comes back as the start screen with it, which replaces the one
# open. Esc on the list goes back to the start screen as it was.
choose_on_list() {
    local origin=$1 key=$2 folder=$3 row=$4 answer option status=0
    post_choice "$origin" "$key" "$START_SCREEN" start "$row" "$folder/good.json" "$folder/list.json" || status=$?
    [ "$status" = 0 ] || return 0
    answer=$(screen_run "$folder/list.json" < /dev/tty 2> /dev/tty) || return 0
    option=$(printf '%s\n' "$answer" | jq -r '.key // ""')
    post_choice "$origin" "$key" "$START_SCREEN" start-choice "$option" "$folder/list.json" "$folder/next.json" || return 0
    cp "$folder/next.json" "$folder/good.json"
    mv "$folder/next.json" "$folder/screen.json"
}

# The address of the row or tab chosen on a screen, or nothing when it names none.
item_address() {
    jq -r --argjson answer "$2" -f "$JOURNAL_BUNDLE/item-address.jq" "$1"
}

# Shows the screen at an address of the journal, and each screen or tab chosen from it, until Esc goes back or a choice
# leads to the start screen, which then replaces the one open; a page of the journal opens in the browser instead, and a
# row that only tells something leaves the screen as it is.
show_tabs() {
    local origin=$1 key=$2 start=$3 address=$4 shown= focus= folder answer chosen
    folder=$(mktemp -d) || return 0
    while :; do
        case "$address" in
            "$origin"/*) ask_to_open "$address"; address=$shown ;;
            *) fetch_screen "$origin" "$key" "$address" "$folder/screen.json" 20 || break; shown=$address ;;
        esac
        [ -f "$folder/screen.json" ] || break
        if [ "$(jq -r '.key' "$folder/screen.json")" = start ]; then
            [ -z "$start" ] || replace_start_screen "$folder/screen.json" "$start"
            break
        fi
        jq --arg focus "$focus" '. + {focus: $focus}' "$folder/screen.json" > "$folder/focused.json" || break
        focus=
        answer=$(screen_run "$folder/focused.json" < /dev/tty 2> /dev/tty) || break
        case "$(printf '%s\n' "$answer" | jq -r '.action + ":" + (.key // "")')" in
            choose:send) move_files "$origin" "$key" send; focus=send ;;
            choose:get) move_files "$origin" "$key" get; focus=get ;;
            tab:*)
                address=$(item_address "$folder/screen.json" "$answer")
                focus=$(jq -r 'first(.sections[] | select(.type == "tabs") | .key)' "$folder/screen.json")
                ;;
            *) chosen=$(item_address "$folder/screen.json" "$answer"); address=${chosen:-$address} ;;
        esac
    done
    rm -rf -- "$folder"
}

# The start screen a choice led to takes the place of the one open; journal tools has none open, and just ends.
replace_start_screen() {
    cp "$1" "$2/good.json"
    mv "$1" "$2/screen.json"
}

# Shows the page's address and opens it in the user's browser once they agree; the folder's key never goes along.
ask_to_open() {
    local address=$1 values
    values=$(mktemp) || return 0
    jq -n --arg address "$address" --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" \
        '{address: $address, project: $project}' > "$values"
    if screen_run "$JOURNAL_BUNDLE/browser/open-page.json" "$values" < /dev/tty > /dev/null 2> /dev/tty; then
        open_in_browser "$address"
    fi
    rm -f -- "$values"
}

open_in_browser() {
    case "$(uname -s)" in
        Darwin) open "$1" > /dev/null 2>&1 ;;
        *) xdg-open "$1" > /dev/null 2>&1 ;;
    esac
}

# The earlier conversations of this folder; a chosen one goes on here once its owner allows it on the project page.
# Prints its values with the new run's session and token as JSON, or nothing when none was chosen.
continue_chat() {
    local origin=$1 key=$2 folder answer chat status=0
    folder=$(mktemp -d) || return 1
    fetch_screen "$origin" "$key" "$CHATS_SCREEN" "$folder/screen.json" 20 || status=$?
    while [ "$status" = 0 ] && answer=$(screen_run "$folder/screen.json" < /dev/tty 2> /dev/tty); do
        chat=$(printf '%s\n' "$answer" | jq -r '.key // ""')
        case "$chat" in
            '' | *[!0-9A-Za-z]*) break ;;
        esac
        go_on_with_chat "$origin" "$key" "$chat" "$folder" && break
    done
    rm -rf -- "$folder"
}

# Goes on with the chat once the journal and its owner allow it; prints its values with the new run's session and token.
go_on_with_chat() {
    local origin=$1 key=$2 chat=$3 folder=$4
    request_continuation "$origin" "$key" "$chat" "$folder" || return 1
    wait_for_owner "$origin" "$key" "$chat" "$folder" || return 1
    jq -c --slurpfile run "$folder/run.json" --arg token "$(cat "$folder/token")" \
        '.values + {session: $run[0].session, programLabel: $run[0].programLabel, token: $token}' "$folder/continue.json"
}

# journal --continue or journal resume --last, with either program's spelling: the newest chat of this folder, on the
# program named or else on the one it ran on, goes on at once without the start screen. When none can, one line says
# so and the start screen opens.
asks_continuation() {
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
    local origin=$1 key=$2 program=$3 folder chat chosen=
    shift 3
    folder=$(mktemp -d) || return 0
    if fetch_screen "$origin" "$key" "$(chats_address "$program")" "$folder/screen.json" 20; then
        chat=$(jq -r '[.sections[] | select(.type == "list") | .items[]][0].key // ""' "$folder/screen.json")
        [ -z "$chat" ] || chosen=$(go_on_with_chat "$origin" "$key" "$chat" "$folder") || chosen=
    fi
    rm -rf -- "$folder"
    if [ -n "$chosen" ]; then
        refuse_shared_connection
        start_program "$origin" "$chosen" "$(start_value "$chosen" token)" "$@"
    fi
    printf 'journal: no chat of this folder can be continued here, so a new one starts.\n' >&2
}

# The address of the folder's chats, only those of the program when one is named.
chats_address() {
    printf '%s\n' "$CHATS_SCREEN" | jq -rR --arg program "$1" --arg model '' --arg effort '' --arg notice '' \
        -f "$JOURNAL_BUNDLE/screen-address.jq"
}

# Asks the journal to let this terminal go on with the chat; a refusal, such as a chat open in another terminal, is
# shown until Enter.
request_continuation() {
    local origin=$1 key=$2 chat=$3 folder=$4 status
    status=$(printf 'header = "Authorization: Bearer %s"\n' "$key" | curl -q --config - --silent --max-time 20 \
        --max-filesize 65536 --header 'Accept: application/json' --data-urlencode "machine=$(hostname)" \
        --output "$folder/continue.json" --write-out '%{http_code}' "$origin/terminal/chats/$chat/continue") || status=000
    [ "$status" = 200 ] && return 0
    tell_refusal "$folder/continue.json"
    return 1
}

# Shows the code and where to allow this terminal, and asks the journal every two seconds whether it may go on. Ends
# with 0 once a new run of the chat's agent is bound to it, written to run.json, and with 1 when it was not allowed.
wait_for_owner() {
    local origin=$1 key=$2 chat=$3 folder=$4 poller answer
    make_secret > "$folder/token"
    jq --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" '{code, address, project: $project}' \
        "$folder/continue.json" > "$folder/waiting.json" || return 1
    poll_reconnect "$origin" "$key" "$chat" "$folder" &
    poller=$!
    answer=$(screen_run "$JOURNAL_BUNDLE/continue/waiting-for-owner.json" "$folder/waiting.json" < /dev/tty 2> /dev/tty) ||
        answer=
    kill "$poller" 2> /dev/null
    [ "$(printf '%s\n' "$answer" | jq -r '.action // ""' 2> /dev/null)" = finished ] || return 1
    [ "$(jq -r '.ended' "$folder/waiting.json")" = 0 ] && return 0
    tell_refusal "$folder/run.json"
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

# Shows the journal's message of a refused request until Enter.
tell_refusal() {
    local message
    message=$(jq -r '.message // empty' "$1" 2> /dev/null) || message=
    [ -n "$message" ] || message='The journal did not let this terminal go on with that conversation.'
    printf '\r\n%s Press Enter to go back.' "$message" > /dev/tty
    read -r _ < /dev/tty
}

# The start screen's address with what was named on the command line, so it opens with that chosen, and with the notice
# it shows, such as a chat that could not be registered.
start_address() {
    printf '%s\n' "$START_SCREEN" | jq -rR --arg program "$1" --arg model "$2" --arg effort "$3" --arg notice "$4" \
        -f "$JOURNAL_BUNDLE/screen-address.jq"
}

# The start screen again with everything chosen before, saying that the journal did not register the chat.
start_address_again() {
    printf '%s\n' "$START_SCREEN" | jq -rR --argjson values "$1" --arg notice not-registered -f "$JOURNAL_BUNDLE/screen-address.jq"
}

# The files of this folder's project, for journal tools.
open_project_files() {
    menu_has_terminal || return 1
    require_safe_origin "$1"
    show_tabs "$1" "$2" '' "$FILES_SCREEN"
}

# One value the start screen's choices hold, or nothing.
start_value() {
    [ -n "$1" ] || return 0
    printf '%s\n' "$1" | jq -r --arg name "$2" '.[$name] // ""'
}

# Reads the open screen again every two seconds, one request at a time: a new screen replaces it and keeps what was typed,
# no answer shows it offline until the journal is back, and a refused key or a screen that is gone ends it.
refresh_screen() {
    local origin=$1 key=$2 folder=$3 path wait=2 reads=0 status
    while :; do
        wait_or_retry "$folder" "$wait"
        path=$(jq -r '.refreshAddress // ""' "$folder/good.json")
        [ -n "$path" ] || return 0
        wait=2
        status=0
        fetch_screen "$origin" "$key" "$path" "$folder/fresh.json" 5 automatic || status=$?
        reads=$((reads + 1))
        case "$status" in
            0)
                cp "$folder/fresh.json" "$folder/good.json"
                mv "$folder/fresh.json" "$folder/screen.json"
                ;;
            5) wait=$(cat "$folder/fresh.json.wait") ;;
            2 | 3 | 4)
                jq -n --argjson ended "$status" '{finished: "yes", ended: $ended}' > "$folder/values.json.new"
                mv "$folder/values.json.new" "$folder/values.json"
                return 0
                ;;
            *) show_offline "$folder" ;;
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

# The open screen becomes the offline screen, which keeps its progress and offers Try again and Quit.
show_offline() {
    local names offline
    names=$(jq -n --arg journal "${JOURNAL_SERVER_FOLDER##*/}" --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" \
        '{journal: $journal, project: $project}')
    offline=$(jq --argjson state "$names" -f "$JOURNAL_BUNDLE/screen-fill.jq" "$JOURNAL_BUNDLE/offline/journal-offline.json") ||
        return 0
    jq --argjson offline "$offline" -f "$JOURNAL_BUNDLE/screen-offline.jq" "$1/good.json" > "$1/offline.json" &&
        mv "$1/offline.json" "$1/screen.json"
}

# The key goes only to the confirmed journal, over HTTPS or to this machine itself.
require_safe_origin() {
    case "$1" in
        https://* | http://127.0.0.1 | http://127.0.0.1:* | http://localhost | http://localhost:* | 'http://[::1]' | 'http://[::1]:'*) ;;
        *)
            printf 'journal: %s is not an HTTPS address, so the folder key is not sent there.\n' "$1" >&2
            exit 1
            ;;
    esac
}

# The first screen's address missing means the journal is older than this command.
stop_for_first_screen() {
    [ "$1" != 3 ] || stop_screen "this version asks for a screen the journal does not have; update the journal"
    stop_for_screen "$1"
}

# Says why a screen cannot be shown, from what fetch_screen ended with.
stop_for_screen() {
    case "$1" in
        2) stop_screen "this folder is no longer linked to the journal; link it again from its project page" ;;
        3) stop_screen "this is no longer there" ;;
        4) stop_screen "the journal sends a screen this version cannot draw; update the journal command by linking the folder again" ;;
        6) stop_screen "the journal named an address this command does not follow" ;;
        *) stop_screen "the journal did not send its screen" ;;
    esac
}

stop_screen() {
    printf 'journal: %s.\n' "$1" >&2
    exit 1
}

journal_answers() {
    curl -q --silent --fail --max-time 10 --output /dev/null "$1/up"
}

# What the start screen would start with, for a start without a user at the terminal; a program the journal does not
# offer starts nothing.
read_start_values() {
    local origin=$1 key=$2 address=$3 program=$4 model=$5 effort=$6 file status=0 values
    require_safe_origin "$origin"
    file=$(mktemp) || return 1
    fetch_screen "$origin" "$key" "$address" "$file" 20 || status=$?
    values=$(jq -c '.values' "$file" 2> /dev/null) || values=
    rm -f -- "$file"
    [ "$status" = 0 ] || stop_for_first_screen "$status"
    if [ -n "$program" ] && [ "$(start_value "$values" program)" != "$program" ]; then
        printf 'journal: there is no program called %s. Run journal to choose one.\n' "$program" >&2
        return 2
    fi
    # Without a screen nothing else is chosen, so the model and effort given on the command line are used as they are.
    printf '%s\n' "$values" | jq -c --arg model "$model" --arg effort "$effort" \
        'if $model == "" then . else .model = $model end | if $effort == "" then . else .effort = $effort end'
}

# What the chat starts with as JSON: what was chosen, its name, and the options given on the command line, which win.
chat_values() {
    printf '%s\n' "$1" | jq -c \
        --arg name "$(basename "$PWD") $(date '+%d %b %H:%M')" -f "$JOURNAL_BUNDLE/chat-values.jq"
}

option_value() {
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

# Registers the chat with its values and prints its session and its program's name; the folder key reaches curl on its standard input, and the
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
        --header 'Accept: application/json' "$origin/terminal/sessions") || return 1
    printf '%s' "$reply" | jq -ec 'select(.session | type == "string" and test("^[0-9a-z]+$")) | {session, programLabel, wakeWay}'
}

stop_unregistered() {
    printf 'journal: the journal did not register this chat; nothing was started.\n' >&2
    exit 1
}

# Starts the program of a registered chat in its own folder, with its model and effort and its run's token.
start_program() {
    local origin=$1 values=$2 token=$3 program config
    shift 3
    program=$(start_value "$values" program)
    case "$program" in
        '' | *[!0-9a-z-]*) program=none ;;
    esac
    if [ ! -f "$JOURNAL_BUNDLE/lib/programs/$program.sh" ]; then
        printf 'journal: this version of the journal command cannot start that program; link the folder again to update it.\n' >&2
        exit 1
    fi
    . "$JOURNAL_BUNDLE/lib/programs/$program.sh"
    config=$(write_chat_config "$origin" "$(start_value "$values" session)") || stop_unconfigured
    remember_run "$config" "$token" "$(start_value "$values" programLabel)"
    start_value "$values" wakeWay > "$config/wake-way"
    run_program "$program" "$config" "$token" "$(start_value "$values" model)" "$(start_value "$values" effort)" "$@"
}

write_chat_config() (
    local origin=$1 session=$2 homes config
    homes=$(chat_homes_folder)
    config="$homes/$session"
    umask 077
    mkdir -p "$homes" && chmod 700 "$homes" || return 1
    mkdir "$config" || return 1
    # The archive keeps no file modes, so the segment wrapper the rewritten shell lines run is made runnable here.
    chmod 0755 "$JOURNAL_BUNDLE/bin/journal-segment" || return 1
    prepare_program "$config" "$origin" || return 1
    printf '%s\n' "$config"
)

# Each chat's home lies in the user's own state folder, one folder per linked server, never in the project.
chat_homes_folder() {
    printf '%s/journal/%s\n' "${XDG_STATE_HOME:-$HOME/.local/state}" "${JOURNAL_SERVER_FOLDER##*/}"
}

stop_unconfigured() {
    printf 'journal: the chat configuration could not be written. No program was started.\n' >&2
    exit 1
}

run_program() {
    local program=$1 config=$2 model=$4 effort=$5 remaining argument status first
    local JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_CONTEXT_USAGE_READER
    JOURNAL_TOKEN=$3
    JOURNAL_ORIGIN_FILE="$JOURNAL_SERVER_FOLDER/origin"
    JOURNAL_CONTEXT_USAGE_READER="$JOURNAL_BUNDLE/$program-context-usage.jq"
    shift 5
    export JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_CONTEXT_USAGE_READER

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
            *) set -- "$@" "$argument" ;;
        esac
    done

    cd "$JOURNAL_PROJECT_ROOT" || stop_unconfigured
    # Ctrl-C belongs to the program; a closed terminal or a stop still ends the chat's run.
    trap ':' INT
    trap 'forget_run "$config"; end_chat_run; exit 129' HUP TERM
    launch_program "$config" "$model" "$effort" "$@"
    status=$?
    forget_run "$config"
    end_chat_run
    exit "$status"
}

# The run's token and folder stay in its own chat folder while it runs, so journal settings in another terminal of
# this user can open its settings.
remember_run() (
    umask 077
    printf '%s' "$2" > "$1/token"
    jq -n --arg folder "$JOURNAL_PROJECT_ROOT" --argjson pid "$$" --arg program "$3" --arg started "$(date '+%H:%M')" \
        '{folder: $folder, pid: $pid, program: $program, started: $started}' > "$1/running.json"
)

forget_run() {
    rm -f -- "$1/token" "$1/running.json"
}

# The settings of a conversation running in this folder, for a terminal where F12 cannot show them: the one running,
# or the one chosen when several run.
open_settings() {
    local runs config token
    runs=$(running_chats)
    case "$(printf '%s' "$runs" | grep -c .)" in
        0)
            printf 'journal: no conversation runs in this folder; start one with journal.\n' >&2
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
running_chats() {
    local config pid folder
    for config in "$(chat_homes_folder)"/*; do
        [ -f "$config/running.json" ] && [ -f "$config/token" ] || continue
        folder=$(jq -r '.folder' "$config/running.json") || continue
        pid=$(jq -r '.pid' "$config/running.json") || continue
        [ "$folder" = "$JOURNAL_PROJECT_ROOT" ] && kill -0 "$pid" 2> /dev/null && printf '%s\n' "$config"
    done
}

# A list of the conversations running here, by when each started; prints the chat folder of the one chosen.
choose_running_chat() {
    local screen answer config
    screen=$(mktemp) || return 1
    for config in $1; do
        jq -c --arg key "$config" '{key: $key, program, started}' "$config/running.json"
    done | jq -s --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" -f "$JOURNAL_BUNDLE/running-chats.jq" > "$screen" ||
        return 1
    answer=$(screen_run "$screen" < /dev/tty 2> /dev/tty) || answer=
    rm -f -- "$screen"
    printf '%s\n' "$answer" | jq -er '.key | select(. != null and . != "")'
}

# Runs the program where the switch key shows its settings over it: in the journal's own tmux on macOS, as the trial
# found script cannot switch there, under script on Linux, and plainly where neither is there, switching is off or no
# user is at the terminal.
run_shown() {
    local JOURNAL_SWITCH_KEY
    JOURNAL_SWITCH_KEY=$(switch_key)
    export JOURNAL_SWITCH_KEY
    if ! menu_has_terminal || [ "$JOURNAL_SWITCH_KEY" = off ]; then
        "$@"
        return
    fi
    case "$(uname -s)" in
        Darwin)
            if tmux -V > /dev/null 2>&1; then
                sh "$JOURNAL_BUNDLE/lib/terminal-tmux.sh" "$@"
                return
            fi
            ;;
        Linux)
            if command -v script > /dev/null 2>&1; then
                sh "$JOURNAL_BUNDLE/lib/terminal-display.sh" "$@"
                return
            fi
            ;;
    esac
    printf '%s cannot open the settings in this terminal. Open them with journal settings in another terminal.\n' \
        "$JOURNAL_SWITCH_KEY" >&2
    "$@"
}

# The run the token was made for ends, so the chat shows offline at once; closing twice does no harm.
end_chat_run() {
    local origin
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || return 0
    printf 'header = "Authorization: Bearer %s"\n' "$JOURNAL_TOKEN" | curl -q --config - --silent --max-time 10 \
        --request POST --output /dev/null "$origin/terminal/sessions/end" || return 0
}

main "$@"
