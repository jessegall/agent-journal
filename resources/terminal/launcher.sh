#!/bin/sh
# Registers a terminal chat with the chosen server and starts it in the project, with its private home kept in the
# user's own state folder, outside every checkout.
set +x
set -u

. "$JOURNAL_BUNDLE/lib/menu.sh"
. "$JOURNAL_BUNDLE/lib/connection-check.sh"
. "$JOURNAL_BUNDLE/lib/project-tools-menu.sh"

# The section types this command draws, which it names to the journal with each screen it asks for.
DRAWN_SECTIONS=header,text,list,button,notice,field,tabs,progress,keys

main() {
    local origin key program token reply session config name model effort fixed_model fixed_effort values start chosen
    local requested account
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    if [ "${1:-}" = tools ]; then
        shift
        project_tools_menu "$origin" "$@"
        exit $?
    fi

    key=$(cat "$JOURNAL_SERVER_FOLDER/key")
    tell_old_link
    wait_for_journal "$origin"
    chosen=$(show_start_screen "$origin" "$key") || exit $?
    refuse_shared_connection
    offer_old_logins_removal
    session=$(start_value "$chosen" session)
    if [ -n "$session" ]; then
        go_on_with_chat "$origin" "$chosen" "$session" "$@"
    fi
    requested=${1:-$(start_value "$chosen" program)}
    program=$(choose_program "$origin" "$requested") || exit $?
    [ "$#" -eq 0 ] || shift
    if [ "$program" = tools ]; then
        project_tools_menu "$origin"
        exit $?
    fi

    . "$JOURNAL_BUNDLE/lib/programs/$program.sh"

    name="$(basename "$PWD") $(date '+%d %b %H:%M')"
    fixed_model=$(option_value --model "$@")
    fixed_effort=$(option_value --effort "$@")
    [ -n "$fixed_model" ] || fixed_model=$(start_value "$chosen" model)
    [ -n "$fixed_effort" ] || fixed_effort=$(start_value "$chosen" effort)
    values=$(choose_chat "$origin" "$program" "$name" "$fixed_model" "$fixed_effort" "$@") || exit $?
    name=$(menu_value "$values" name) || exit 1
    model=$(menu_value "$values" model) || exit 1
    effort=$(menu_value "$values" effort) || exit 1

    token=$(make_secret)
    start=$(make_secret | cut -c1-24)
    account=$(start_value "$chosen" account)
    reply=$(register_chat "$origin" "$key" "$program" "$token" "$name" "$model" "$effort" "$start" "$account") ||
        stop_unregistered
    session=$(printf '%s' "$reply" | jq -er '.session | select(type == "string" and test("^[0-9a-z]+$"))') ||
        stop_unregistered
    config=$(write_chat_config "$origin" "$session") || stop_unconfigured
    run_program "$program" "$config" "$token" "$model" "$effort" "$@"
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
    local origin=$1 key=$2 folder answer chosen refresher continued= status=1
    menu_has_terminal || return 0
    require_safe_origin "$origin"
    folder=$(mktemp -d) || exit 1
    fetch_screen "$origin" "$key" /terminal/menus/v1/start "$folder/screen.json" 20 || stop_for_first_screen "$?"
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
            *) tell_not_built_yet ;;
        esac
    done
    kill "$refresher" 2> /dev/null
    if [ -n "$continued" ]; then
        rm -rf -- "$folder"
        printf '%s\n' "$continued"
        return 0
    fi
    [ "$status" = 0 ] && post_choice "$origin" "$key" start start "$folder/good.json" "$folder/action.json"
    [ "$status" = 0 ] && jq -c '.values' "$folder/action.json"
    rm -rf -- "$folder"
    [ "$status" = 0 ] || stop_for_screen "$status"
}

# A row's list is asked for and shown; the option chosen comes back as the start screen with it, which replaces the one
# open. Esc on the list goes back to the start screen as it was.
choose_on_list() {
    local origin=$1 key=$2 folder=$3 row=$4 answer option status=0
    post_choice "$origin" "$key" start "$row" "$folder/good.json" "$folder/list.json" || status=$?
    [ "$status" = 0 ] || return 0
    answer=$(screen_run "$folder/list.json" < /dev/tty 2> /dev/tty) || return 0
    option=$(printf '%s\n' "$answer" | jq -r '.key // ""')
    post_choice "$origin" "$key" start-choice "$option" "$folder/list.json" "$folder/next.json" || return 0
    cp "$folder/next.json" "$folder/good.json"
    mv "$folder/next.json" "$folder/screen.json"
}

# The earlier conversations of this folder; a chosen one goes on here once its owner allows it on the project page.
# Prints its values with the new run's session and token as JSON, or nothing when none was chosen.
continue_chat() {
    local origin=$1 key=$2 folder answer chat status=0
    folder=$(mktemp -d) || return 1
    fetch_screen "$origin" "$key" /terminal/menus/v1/chats "$folder/screen.json" 20 || status=$?
    while [ "$status" = 0 ] && answer=$(screen_run "$folder/screen.json" < /dev/tty 2> /dev/tty); do
        chat=$(printf '%s\n' "$answer" | jq -r '.key // ""')
        case "$chat" in
            '' | *[!0-9A-Za-z]*) break ;;
        esac
        request_continuation "$origin" "$key" "$chat" "$folder" || continue
        wait_for_owner "$origin" "$key" "$chat" "$folder" || continue
        jq -c --slurpfile run "$folder/run.json" --arg token "$(cat "$folder/token")" \
            '.values + {session: $run[0].session, token: $token}' "$folder/continue.json"
        break
    done
    rm -rf -- "$folder"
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

# Sends a choice made on a screen with that screen's values, and writes the journal's answer: a screen, checked as any
# screen is, or an action. Ends with 7 when what the screen was made from changed, and otherwise as fetch_screen does.
post_choice() {
    local origin=$1 key=$2 screen=$3 button=$4 made=$5 file=$6 body status
    body=$(jq -c --arg screen "$screen" --arg button "$button" \
        '{version: "1", screen: $screen, button: $button, values: (.values // {})}' "$made") || return 1
    status=$(printf 'header = "Authorization: Bearer %s"\n' "$key" | curl -q --config - --silent --max-time 20 \
        --max-filesize 65536 --header 'Accept: application/json' --header 'Content-Type: application/json' \
        --header "Journal-Screen-Sections: $DRAWN_SECTIONS" --data "$body" --output "$file.raw" \
        --write-out '%{http_code}' "$origin/terminal/menus/v1/start") || status=000
    case "$status" in
        200 | 201) ;;
        409) return 7 ;;
        401) return 2 ;;
        406) return 4 ;;
        *) return 1 ;;
    esac
    if jq -e 'has("action")' "$file.raw" > /dev/null 2>&1; then
        mv "$file.raw" "$file"
        return 0
    fi
    jq --argjson sections "$(printf '%s' "$DRAWN_SECTIONS" | jq -R 'split(",")')" -f "$JOURNAL_BUNDLE/screen-check.jq" \
        "$file.raw" > "$file" 2> /dev/null || return 1
    rm -f -- "$file.raw"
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
        fetch_screen "$origin" "$key" "$path" "$folder/fresh.json" 5 || status=$?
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

# Reads a screen of at most 64 KiB of JSON into the file, checked by screen-check.jq. Ends with 0 when read, 2 for a
# refused key, 3 for a screen that is gone, 4 for one this version cannot draw, 5 when asked to wait (seconds in the
# file's .wait), 6 for an address it does not follow and 1 for no usable answer.
fetch_screen() {
    local origin=$1 key=$2 path=$3 file=$4 deadline=$5 status
    case "$path" in
        /[!/]* | /) ;;
        *) return 6 ;;
    esac
    case "$path" in
        */./* | */../* | */. | */..) return 6 ;;
    esac
    status=$(printf 'header = "Authorization: Bearer %s"\n' "$key" | curl -q --config - --silent --max-time "$deadline" \
        --max-filesize 65536 --header 'Accept: application/json' --header "Journal-Screen-Sections: $DRAWN_SECTIONS" \
        --dump-header "$file.headers" --output "$file.raw" --write-out '%{http_code} %{content_type}' "$origin$path") ||
        status='000 none'
    case "$status" in
        '200 application/json'*) ;;
        401*) return 2 ;;
        404* | 410*) return 3 ;;
        406*) return 4 ;;
        429* | 503*)
            retry_after "$file.headers" > "$file.wait"
            return 5
            ;;
        *) return 1 ;;
    esac
    [ "$(wc -c < "$file.raw")" -le 65536 ] || return 1
    jq --argjson sections "$(printf '%s' "$DRAWN_SECTIONS" | jq -R 'split(",")')" -f "$JOURNAL_BUNDLE/screen-check.jq" \
        "$file.raw" > "$file" 2> /dev/null || return 1
    rm -f -- "$file.raw" "$file.headers"
}

# The seconds a Retry-After header asks for, kept between 2 and 30.
retry_after() {
    local seconds
    seconds=$(tr -d '\r' < "$1" | sed -n 's/^[Rr]etry-[Aa]fter: *\([0-9][0-9]*\)$/\1/p' | head -n 1)
    [ -n "$seconds" ] || seconds=2
    [ "$seconds" -ge 2 ] || seconds=2
    [ "$seconds" -le 30 ] || seconds=30
    printf '%s\n' "$seconds"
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

# A choice the journal offers that this version of the command does not do yet.
tell_not_built_yet() {
    printf 'journal: this version of the journal command cannot do that yet. Press Enter to go back.' > /dev/tty
    read -r _ < /dev/tty
}

journal_answers() {
    curl -q --silent --fail --max-time 10 --output /dev/null "$1/up"
}

choose_program() {
    local origin=$1 requested=$2 values name first
    if [ -n "$requested" ]; then
        case "$requested" in
            *[!a-z0-9-]*) ;;
            *)
                if jq -e --arg command "$requested" 'any(.[]; .command == $command)' "$JOURNAL_BUNDLE/drivers.json" >/dev/null
                then
                    printf '%s\n' "$requested"
                    return
                fi
                ;;
        esac
        printf '%s\n' 'journal: choose a program from the journal menu.' >&2
        return 2
    fi

    first=$(jq -er '.[0].command' "$JOURNAL_BUNDLE/drivers.json") || return 1
    if ! menu_has_terminal; then
        printf '%s\n' "$first"
        return
    fi

    name=$(basename "$JOURNAL_PROJECT_ROOT")
    values=$(show_menu program chat_state "$origin" "$first" "$name" '' '') || return $?
    menu_value "$values" program
}

choose_chat() {
    local origin=$1 program=$2 name=$3 model=$4 effort=$5
    shift 5
    if menu_has_terminal && ! has_continue "$@"; then
        show_menu new-chat chat_state "$origin" "$program" "$name" "$model" "$effort"
        return $?
    fi

    chat_state "$origin" "$program" "$name" "$model" "$effort" |
        jq -er 'to_entries[] | select(.key == "defaultName" or .key == "model" or .key == "effort")
               | (if .key == "defaultName" then "name" else .key end) + "=" + (.value | tojson)'
}

has_continue() {
    local argument
    for argument do
        [ "$argument" != --continue ] || return 0
    done
    return 1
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

chat_state() {
    local project folder
    project=$(basename "$JOURNAL_PROJECT_ROOT")
    folder="$JOURNAL_SERVER_FOLDER/folder.json"
    if [ ! -r "$folder" ]; then folder=/dev/null; fi
    jq -n --arg journal "$1" --arg program "$2" --arg name "$3" --arg model "$4" --arg effort "$5" \
        --arg path "$JOURNAL_PROJECT_ROOT" --arg project "$project" --slurpfile folders "$folder" \
        --slurpfile programs "$JOURNAL_BUNDLE/drivers.json" -f "$JOURNAL_BUNDLE/launcher-state.jq"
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

# The folder key reaches curl on its standard input and the journal keeps only the token's digest.
register_chat() {
    local digest name=$5 model=$6 effort=$7 start=$8 account=${9:-} terminal reply
    digest=$(printf '%s' "$4" | sha256_of)
    terminal="tty-$(make_secret | cut -c1-8)"
    reply=$(printf 'header = "Authorization: Bearer %s"\n' "$2" | curl -q --config - --silent --fail --max-time 20 \
        --data-urlencode "command=$3" --data-urlencode "name=$name" --data-urlencode "terminal=$terminal" \
        --data-urlencode "token_digest=$digest" --data-urlencode "model=$model" --data-urlencode "effort=$effort" \
        --data-urlencode "start=$start" --data-urlencode "account=$account" \
        --header 'Accept: application/json' "$1/terminal/sessions") || return 1
    printf '%s' "$reply"
}

stop_unregistered() {
    if menu_has_terminal; then
        menu_run "$JOURNAL_BUNDLE/menus/error.json" "$JOURNAL_BUNDLE/menus/registration-error.json" || :
    fi

    printf 'journal: the journal did not register this chat; nothing was started.\n' >&2
    exit 1
}

# Starts the program of a conversation taken up again, with its agent's model and effort and the new run's token.
go_on_with_chat() {
    local origin=$1 chosen=$2 session=$3 program model effort token config
    shift 3
    program=$(choose_program "$origin" "$(start_value "$chosen" program)") || exit $?
    model=$(start_value "$chosen" model)
    effort=$(start_value "$chosen" effort)
    token=$(start_value "$chosen" token)
    . "$JOURNAL_BUNDLE/lib/programs/$program.sh"
    config=$(write_chat_config "$origin" "$session") || stop_unconfigured
    run_program "$program" "$config" "$token" "$model" "$effort" "$@"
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
    local program=$1 config=$2 model=$4 effort=$5 remaining argument status
    local JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_CONTEXT_USAGE_READER
    JOURNAL_TOKEN=$3
    JOURNAL_ORIGIN_FILE="$JOURNAL_SERVER_FOLDER/origin"
    JOURNAL_CONTEXT_USAGE_READER="$JOURNAL_BUNDLE/$program-context-usage.jq"
    shift 5
    export JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_CONTEXT_USAGE_READER

    remaining=$#
    while [ "$remaining" -gt 0 ]; do
        argument=$1
        shift
        remaining=$((remaining - 1))
        case "$argument" in
            --model|-m|--effort)
                [ "$remaining" -gt 0 ] || stop_unconfigured
                shift
                remaining=$((remaining - 1))
                ;;
            --model=*|--effort=*) ;;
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
    trap 'end_chat_run; exit 129' HUP TERM
    launch_program "$config" "$model" "$effort" "$@"
    status=$?
    end_chat_run
    exit "$status"
}

# The run the token was made for ends, so the chat shows offline at once; closing twice does no harm.
end_chat_run() {
    local origin
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || return 0
    printf 'header = "Authorization: Bearer %s"\n' "$JOURNAL_TOKEN" | curl -q --config - --silent --max-time 10 \
        --request POST --output /dev/null "$origin/terminal/sessions/end" || return 0
}

main "$@"
