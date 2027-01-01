#!/bin/sh
# The journal command in a linked folder: registers a terminal chat with the chosen server and starts it in the project,
# with its private home kept in the user's own state folder, outside every checkout.
set +x
set -u

. "$JOURNAL_BUNDLE/lib/menu.sh"
. "$JOURNAL_BUNDLE/lib/show-help.sh"
. "$JOURNAL_BUNDLE/lib/digest.sh"
. "$JOURNAL_BUNDLE/lib/signed-request.sh"
. "$JOURNAL_BUNDLE/lib/journal-updates.sh"
. "$JOURNAL_BUNDLE/lib/client-update.sh"
. "$JOURNAL_BUNDLE/lib/connection-check.sh"
. "$JOURNAL_BUNDLE/lib/screen-requests.sh"
. "$JOURNAL_BUNDLE/lib/switch-key.sh"
. "$JOURNAL_BUNDLE/lib/transfer-files.sh"
. "$JOURNAL_BUNDLE/lib/agent-guides.sh"
. "$JOURNAL_BUNDLE/lib/copies-folder.sh"
. "$JOURNAL_BUNDLE/lib/clean-copy.sh"
. "$JOURNAL_BUNDLE/lib/busy-provider.sh"
. "$JOURNAL_BUNDLE/lib/headless.sh"
. "$JOURNAL_BUNDLE/lib/machine-mark.sh"
. "$JOURNAL_BUNDLE/lib/link-files.sh"
. "$JOURNAL_BUNDLE/lib/temporary-folder.sh"
. "$JOURNAL_BUNDLE/lib/live-screen.sh"
. "$JOURNAL_BUNDLE/lib/start-screen.sh"
. "$JOURNAL_BUNDLE/lib/continue-chat.sh"
. "$JOURNAL_BUNDLE/lib/driver-flags.sh"
. "$JOURNAL_BUNDLE/lib/start-again.sh"
. "$JOURNAL_BUNDLE/lib/running-chats.sh"
. "$JOURNAL_BUNDLE/lib/machine-drivers.sh"
. "$JOURNAL_BUNDLE/lib/installed-programs.sh"
. "$JOURNAL_BUNDLE/lib/run-driver.sh"

# What register_chat ends with when the start code made a chat with other choices before.
START_USED=4

# The files of the folder's project, shown on their own.
FILES_SCREEN='/terminal/menus/v1/project-files?alone=yes'

main() {
    local JOURNAL_ORIGIN JOURNAL_SCREEN_KEY
    show_help "$@"
    use_temporary_root
    if [ "${1:-}" = machine-agent ] && [ -n "${JOURNAL_MACHINE_RUN:-}" ]; then
        keep_work_folder
        start_machine_agent "$(cat "$JOURNAL_SERVER_FOLDER/origin")"
        exit $?
    fi
    # The journal's screens a choice leads to are read from here, with the folder's key.
    JOURNAL_ORIGIN=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    JOURNAL_SCREEN_KEY=$(cat "$JOURNAL_SERVER_FOLDER/key")
    run_named_command "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" "$@"
    start_chat "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" "$@"
}

# The commands that start no chat of their own, each of which ends here; any other words go on to a chat.
run_named_command() {
    local origin key
    origin=$1
    key=$2
    shift 2
    case "${1:-}" in
        tools)
            shift
            [ "$#" -eq 0 ] || exec sh "$JOURNAL_BUNDLE/project-tools.sh" "$@"
            keep_work_folder
            open_project_files "$origin" "$key"
            exit $?
            ;;
        agents)
            shift
            exec sh "$JOURNAL_BUNDLE/agents.sh" "$@"
            ;;
        panic)
            report_panic
            exit $?
            ;;
        # Without a work folder of its own, which goes when this ends while the subagents it started go on.
        subagents)
            start_waiting_subagents "$origin"
            exit $?
            ;;
    esac
    keep_work_folder
    remove_journal_skills "$JOURNAL_PROJECT_ROOT" "$(read_project_guides)" ignored
    case "${1:-}" in
        subagent) start_subagent "$origin" ;;
        settings)
            open_settings
            exit $?
            ;;
        switch-key)
            sh "$JOURNAL_BUNDLE/switch-key.sh"
            exit $?
            ;;
        updates)
            sh "$JOURNAL_BUNDLE/updates-screen.sh" "$origin"
            exit $?
            ;;
    esac
}

# Goes on with the chat the words name, or starts a new one with what the start screen was given.
start_chat() {
    local origin key driver given_model given_effort chosen address installed
    origin=$1
    key=$2
    shift 2
    print_old_link_notice
    [ -z "${JOURNAL_RESTART_CODE:-}" ] || go_on_after_restart "$origin" "$key" "$@"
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
    installed=$(offer_installed_programs "$driver") || {
        report_missing_programs "$origin" "$key"
        exit 2
    }
    given_model=$(read_argument --model "$@")
    given_effort=$(read_argument --effort "$@")
    address=$(start_address "$driver" "$given_model" "$given_effort" '' "$(skip_given "$@")" "$(default_name)" "$(git_given)" "$installed")
    if has_menu_terminal; then
        chosen=$(run_held_menu show_start_screen "$origin" "$key" "$address") || exit $?
    else
        chosen=$(read_start_values "$origin" "$key" "$address" "$driver" "$given_model" "$given_effort") || exit $?
    fi
    refuse_shared_connection
    offer_leftover_logins_removal
    register_and_start "$origin" "$key" "$chosen" "$@"
}

# Registers the chosen chat and runs its driver; when the journal does not register it, the start screen says so and what
# was chosen stays: register_and_start <origin> <key> <chosen> [driver words...]
register_and_start() {
    local origin key chosen token session values start reply
    origin=$1
    key=$2
    chosen=$3
    shift 3
    start=$(make_secret | cut -c1-24)
    token=$(make_secret)
    while :; do
        session=$(start_value "$chosen" session)
        if [ -n "$session" ]; then
            start_driver "$origin" "$chosen" "$(start_value "$chosen" token)" "$@"
        fi
        values=$(build_chat_values "$chosen") || exit 1
        reply=$(register_chat "$origin" "$key" "$token" "$start" "$values") && break
        if [ $? -eq "$START_USED" ]; then
            # The answer to an earlier try got lost and its chat has other choices: these are for a chat of their own.
            start=$(make_secret | cut -c1-24)
            token=$(make_secret)
            reply=$(register_chat "$origin" "$key" "$token" "$start" "$values") && break
        fi
        has_menu_terminal || stop_unregistered
        chosen=$(run_held_menu show_start_screen "$origin" "$key" "$(start_address_again "$values")") || exit $?
    done
    values=$(printf '%s\n' "$values" "$reply" | HOME=/dev/null jq -sc '.[0] + .[1]') || stop_unregistered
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

# The files of this folder's project, for journal tools.
open_project_files() {
    local folder status=0
    has_menu_terminal || return 1
    require_safe_origin "$1"
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    fetch_screen "$1" "$2" "$FILES_SCREEN" "$folder/screen.json" 20 || status=$?
    [ "$status" -ne 0 ] || run_screen "$folder/screen.json" || :
    rm -rf -- "$folder"
}

# Notifies the journal that this machine has no program for the chat, so its page shows how to get one.
report_missing_programs() {
    send_signed "$2" --fail --max-time 10 --request POST --output /dev/null "$1/terminal/programs-missing" || :
}

make_secret() {
    od -An -N32 -tx1 /dev/urandom | tr -d ' \n'
}

# Registers the chat with its values and prints its session, its driver's name and its page; the journal keeps only the
# token's digest. The same start code and token give back the one chat; a start code that made another ends with START_USED.
register_chat() {
    local origin=$1 key=$2 token=$3 start=$4 values=$5 digest terminal reply
    digest=$(printf '%s' "$token" | sha256_of)
    terminal="tty-$(printf '%s' "$start" | cut -c1-8)"
    reply=$({
        printf '%s\n' "$values" | HOME=/dev/null jq -r -f "$JOURNAL_BUNDLE/curl-values.jq"
        machine_request_header "$origin"
        print_machine_mark_line "$origin"
    } |
        send_signed_lines "$key" --fail --write-out '\n%{http_code}' --max-time 20 --data-urlencode "terminal=$terminal" \
            --data-urlencode "token_digest=$digest" --data-urlencode "start=$start" \
            --header "Journal-Typing: $(print_typing_support)" --header 'Accept: application/json' \
            "$origin/terminal/sessions") || return "$(register_failure "${reply##*[!0-9]}")"
    printf '%s' "${reply%???}" | HOME=/dev/null jq -ec 'select(.session | type == "string" and test("^[0-9a-z]+$")) | {session, driverLabel, deliveryMethod, chatAddress, waitingPage, loginKey}'
}

# The status register_chat ends with for the HTTP status the journal answered.
register_failure() {
    [ "$1" = 409 ] && echo "$START_USED" || echo 1
}

machine_request_header() {
    local file="${XDG_CONFIG_HOME:-$HOME/.config}/journal/connect/machine.json"
    [ -s "$file" ] || return 0
    HOME=/dev/null jq -r --arg origin "$1" '
        select(.address == $origin) | .key | select(test("^[a-f0-9]{64}$")) | "header = \"Journal-Machine: \(.)\""
    ' "$file"
}

stop_unregistered() {
    print_text launcher.unregistered >&2
    exit 1
}

stop_unconfigured() {
    print_text launcher.unconfigured >&2
    exit 1
}

main "$@"
