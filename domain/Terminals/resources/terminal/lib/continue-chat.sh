# Goes on with an earlier chat of this folder: the list of them, the one named or the newest, and the owner's yes.

# The address of the folder's conversations.
CHATS_SCREEN=/terminal/menus/v1/chats

# The earlier conversations of this folder; a chosen one goes on here once its owner allows it on the project page.
# Prints its values with the new run's session and token as JSON, or nothing when none was chosen.
continue_chat() {
    local origin=$1 key=$2 folder CHATS_FOLDER
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    CHATS_FOLDER=$folder
    if fetch_screen "$origin" "$key" "$CHATS_SCREEN" "$folder/screen.json" 20; then
        run_screen "$folder/screen.json" || :
    else
        show_failure "$(print_text launcher.chats_title)" "$(print_text launcher.chats_failed)"
    fi
    [ ! -f "$folder/continued" ] || cat "$folder/continued"
    rm -rf -- "$folder"
}

# Goes on with the chat once the journal and its owner allow it; prints its values with the new run's session, its way
# of waking the driver and its token.
go_on_with_chat() {
    local origin=$1 key=$2 chat=$3 folder=$4
    request_continuation "$origin" "$key" "$chat" "$folder" || return $?
    wait_for_owner "$origin" "$key" "$chat" "$folder" || return 1
    print_continued_values "$folder"
}

# The values of the chat with its new run, as the answers of the journal in the folder give them.
print_continued_values() {
    HOME=/dev/null jq -c --slurpfile run "$1/run.json" --rawfile token "$1/token" \
        '.values + {session: $run[0].session, driverLabel: $run[0].driverLabel,
            deliveryMethod: $run[0].deliveryMethod, loginKey: $run[0].loginKey, token: ($token | rtrimstr("\n"))}' "$1/continue.json"
}

# journal chat <id>: the chat with that id, as its page names it, goes on at once without the start screen.
continue_named_chat() {
    local origin=$1 key=$2 chat=${3:-} folder chosen
    case "$chat" in
        '' | *[!0-9A-Za-z]*) print_text launcher.chat_unnamed >&2 && exit 1 ;;
    esac
    shift 3
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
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
            --continue) return 0 ;;
            -c) is_setting "${2:-}" || return 0 ;;
        esac
        shift
    done
    return 1
}

continue_latest_chat() {
    local origin=$1 key=$2 driver=$3 folder chat chosen=
    shift 3
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 0
    if fetch_screen "$origin" "$key" "$(build_chats_address "$driver")" "$folder/screen.json" 20; then
        chat=$(HOME=/dev/null jq -r '[.sections[] | select(.type == "list") | .items[]][0].key // ""' "$folder/screen.json")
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
    printf '%s\n' "$CHATS_SCREEN" | HOME=/dev/null jq -rR --arg driver "$1" --arg model '' --arg effort '' --arg notice '' \
        -f "$JOURNAL_BUNDLE/screen-address.jq"
}

# Asks the journal to let this terminal go on with the chat; a refusal, such as a chat open in another terminal, is
# shown until Esc. A chat that is gone ends with 4, and shows nothing for a caller that goes on without it.
request_continuation() {
    local origin=$1 key=$2 chat=$3 folder=$4 status stop=0 asked=no tries=0
    while :; do
        status=$(print_machine_mark_line "$origin" | send_signed_lines "$key" --max-time 20 --max-filesize 65536 --header 'Accept: application/json' \
            --data-urlencode "machine=$(hostname)" --data-urlencode "stop=$stop" \
            --output "$folder/continue.json" --write-out '%{http_code}' "$origin/terminal/chats/$chat/continue") ||
            status=000
        # The agent runs without a window: this terminal waits until that program says it ended.
        [ "$status" = 202 ] || break
        if [ "$asked" = no ] && [ "$(HOME=/dev/null jq -r '.working' "$folder/continue.json")" = true ]; then
            asked=yes
            ! is_stop_chosen || stop=1
            print_text launcher.waiting_for_turn >&2
        fi
        tries=$((tries + 1))
        if [ "$stop" = 1 ] && [ "$tries" -gt 15 ]; then
            print_text launcher.still_working >&2
            return 1
        fi
        sleep 2
    done
    if [ "$status" = 200 ] && ! is_earlier_program_gone "$folder"; then
        print_text launcher.still_working >&2
        return 1
    fi
    [ "$status" = 200 ] && return 0
    [ "$status" != 404 ] || [ "${MISSING_CHAT_IS_QUIET:-}" != yes ] || return 4
    show_refusal "$folder/continue.json"
    return 1
}

# Asks once whether to stop the turn that runs; waiting is the answer without a choice, or without a user.
is_stop_chosen() {
    local choice=
    has_user || return 1
    print_text launcher.wait_or_stop > /dev/tty
    read -r choice < /dev/tty || :
    case "$choice" in s | S) return 0 ;; *) return 1 ;; esac
}

# Whether no program without a window of the chat's last run lives on this machine, so this one never joins it.
is_earlier_program_gone() {
    local previous
    previous=$(HOME=/dev/null jq -r '.values.previousRun // empty' "$1/continue.json" | tr 'A-Z' 'a-z')
    case "$previous" in '' | *[!0-9a-z]*) return 0 ;; esac
    previous="$(print_chats_folder)/$previous"
    [ ! -e "$previous/headless" ] || ! is_program_alive "$previous"
}

# Shows the code and where to allow this terminal, and asks the journal every two seconds whether it may go on. Ends
# with 0 once a new run of the chat's agent is bound to it, written to run.json, and with 1 when it was not allowed.
wait_for_owner() (
    local origin=$1 key=$2 chat=$3 folder=$4 poller choice
    make_secret > "$folder/token"
    HOME=/dev/null jq --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" '{code, address, project: $project, started: (now | floor)}' \
        "$folder/continue.json" > "$folder/waiting.json" || return 1
    poll_reconnect "$origin" "$key" "$chat" "$folder" > /dev/null 2>&1 &
    poller=$!
    trap 'kill "$poller" 2> /dev/null; withdraw_request "$origin" "$key" "$chat" "$folder"; exit 129' HUP TERM
    choice=$(run_one_screen "$JOURNAL_BUNDLE/continue/waiting-for-owner.json" "$folder/waiting.json" < /dev/tty 2> /dev/tty) ||
        choice=
    kill "$poller" 2> /dev/null
    if [ "$(printf '%s\n' "$choice" | HOME=/dev/null jq -r '.action // ""' 2> /dev/null)" != finished ]; then
        withdraw_request "$origin" "$key" "$chat" "$folder"
        return 1
    fi
    [ "$(HOME=/dev/null jq -r '.ended' "$folder/waiting.json")" = 0 ] && return 0
    show_refusal "$folder/run.json"
    return 1
)

# Withdraws the request of this terminal at the journal, so the chat no longer offers to allow it.
withdraw_request() {
    send_signed "$2" --max-time 5 --output /dev/null --data-urlencode "secret=$(HOME=/dev/null jq -r '.secret' "$4/continue.json")" \
        "$1/terminal/chats/$3/withdraw" || :
}

# Asks to go on with the chat until the owner allows it; then ends the waiting screen, with 0 for a run bound to the
# chat and 1 for a refusal.
poll_reconnect() {
    local origin=$1 key=$2 chat=$3 folder=$4 secret version digest status ended
    secret=$(HOME=/dev/null jq -r '.secret' "$folder/continue.json")
    version=$(HOME=/dev/null jq -r '.version' "$folder/continue.json")
    digest=$(sha256_of < "$folder/token")
    while :; do
        sleep 2
        status=$(print_machine_mark_line "$origin" | send_signed_lines "$key" --max-time 20 --max-filesize 65536 \
            --header 'Accept: application/json' --data-urlencode "secret=$secret" \
            --data-urlencode "version=$version" --data-urlencode "token_digest=$digest" --output "$folder/run.json" \
            --write-out '%{http_code}' "$origin/terminal/chats/$chat/reconnect") || status=000
        case "$status" in
            202 | 000 | 429 | 503) continue ;;
            200) ended=0 ;;
            *) ended=1 ;;
        esac
        HOME=/dev/null jq --argjson ended "$ended" '. + {finished: "yes", ended: $ended}' "$folder/waiting.json" > "$folder/waiting.new" &&
            mv "$folder/waiting.new" "$folder/waiting.json"
        return 0
    done
}

# Shows the journal's message of a refused request on the failure screen until Esc.
show_refusal() {
    local message
    message=$(HOME=/dev/null jq -r '.message // empty' "$1" 2> /dev/null) || message=
    show_failure "$(print_text launcher.refused_title)" "${message:-$(print_text launcher.continuation_refused)}"
}
