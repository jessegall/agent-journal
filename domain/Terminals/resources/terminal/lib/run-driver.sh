# Runs the driver of a chat in its folder, with the files the chat keeps, until its run ends.

# Starts the driver of a registered chat in its own folder, with its model and effort and its run's token.
start_driver() {
    local origin=$1 values=$2 token=$3 driver config JOURNAL_PROJECT_ROOT=$JOURNAL_PROJECT_ROOT JOURNAL_COMPACT_WINDOW
    shift 3
    load_start_values "$values"
    # A terminal that starts again goes on in the folder it worked in, also when that is a copy.
    if [ "${JOURNAL_HEADLESS:-}" != yes ] && [ "${STARTS_AGAIN:-}" != yes ]; then
        JOURNAL_PROJECT_ROOT=$(prepare_chat_folder "$values") || stop_copy_failed
    fi
    export JOURNAL_PROJECT_ROOT
    cd "$JOURNAL_PROJECT_ROOT" || stop_copy_failed
    driver=$START_DRIVER
    if [ "${JOURNAL_HEADLESS:-}" != yes ]; then
        # Both stay in this shell: without the unset, a name the environment has would be exported again.
        unset AGENT_LOGIN_KEY AGENT_LOGIN
        AGENT_LOGIN_KEY=$START_LOGIN_KEY
    fi
    if ! load_driver "$driver"; then
        print_text launcher.driver_unknown >&2
        exit 1
    fi
    config=$(write_chat_config "$origin" "$START_SESSION") || stop_unconfigured
    remember_run "$config" "$token" "$START_DRIVER_LABEL"
    printf '%s\n' "$START_DELIVERY_METHOD" > "$config/delivery-method"
    # The tokens after which the driver compacts its context, which its file gives it; 0 when it finds them itself, and
    # blank when the journal does not know.
    JOURNAL_COMPACT_WINDOW=$START_COMPACT_WINDOW
    copy_resumed_session "$config" "$START_RESUME"
    if [ "${JOURNAL_HEADLESS:-}" = yes ]; then
        copy_subagent_session "$config" "$START_PREVIOUS_RUN"
    else
        copy_previous_session "$config" "$START_PREVIOUS_RUN"
        copy_previous_choices "$config" "$START_PREVIOUS_RUN"
    fi
    copy_flags "$config" "$START_PREVIOUS_RUN" || :
    name_temporary_folder "$config" "$(print_chats_folder)" "$START_PREVIOUS_RUN"
    run_driver "$driver" "$config" "$token" "$START_MODEL" "$START_EFFORT" "$START_SKIP_FLAG" "$START_WEB_FLAG" "$@"
}

# Shows the new chat in the browser on this machine, and nothing over SSH. A page that waits on the chat, such as New
# chat, turns into it itself, so the browser only comes to the front; otherwise the chat's page is opened.
open_new_chat() {
    local address
    [ -z "${SSH_CONNECTION:-}${SSH_TTY:-}" ] || return 0
    if [ "$(start_value "$1" waitingPage)" = yes ]; then
        front_browser
        return 0
    fi
    address=$(start_value "$1" chatAddress)
    [ -z "$address" ] || open_address "$address" || :
}

# Brings the default browser of a Mac to the front without an address, so it gets no new tab. Other systems have no way
# to do that without one.
front_browser() {
    [ "$(uname -s)" = Darwin ] || return 0
    open -b "$(print_default_browser)" > /dev/null 2>&1 || :
}

# The program the user chose for web addresses, from the user's own settings; Safari when none is written there.
print_default_browser() {
    local browser
    browser=$(defaults export com.apple.LaunchServices/com.apple.launchservices.secure - 2> /dev/null |
        plutil -extract LSHandlers json -o - - 2> /dev/null |
        HOME=/dev/null jq -r '[.[] | select(.LSHandlerURLScheme == "https") | .LSHandlerRoleAll // empty] | last // empty' 2> /dev/null)
    printf '%s\n' "${browser:-com.apple.Safari}"
}

# The folder the chat runs in: this one, or for a separate copy a git worktree of its own made from the repository's
# current commit, which leaves this folder as it is.
prepare_chat_folder() {
    load_start_values "$1"
    if [ "$START_FOLDER" = copy ]; then
        make_copy_folder
    else
        printf '%s\n' "$JOURNAL_PROJECT_ROOT"
    fi
}

# Makes the detached worktree in a folder of the time, named as the project folder is, and prints its path.
make_copy_folder() {
    local parent copy
    parent="$COPIES/$(date +%Y%m%d-%H%M%S)"
    copy="$parent/$(basename "$JOURNAL_PROJECT_ROOT")"
    mkdir -p "$parent" || return 1
    add_project_copy "$JOURNAL_PROJECT_ROOT" "$copy" HEAD --detach > /dev/null 2>&1 || return 1
    copy_terminal_guides "$JOURNAL_PROJECT_ROOT" "$copy"
    add_extra_files "$copy"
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
    keep_resumed_folder "$1" "$2"
}

# A session an earlier chat ran in keeps the folder it had there: keep_resumed_folder <config> <session id>
keep_resumed_folder() {
    local run
    command -v find_session_run > /dev/null || return 0
    run=$(find_session_run "$JOURNAL_PROJECT_ROOT" "$2") || return 0
    ! command -v carry_session_folder > /dev/null || carry_session_folder "$1" "$(print_chats_folder)/$run" || :
}

# A chat that goes on carries on the conversation of its last run, when that ran on this machine with a driver that
# resumes sessions; it starts a new one otherwise: copy_previous_session <config> <run>
copy_previous_session() {
    local session
    case "$2" in '' | *[!0-9A-Za-z]*) return 0 ;; esac
    command -v copy_run_session > /dev/null || return 0
    session=$(copy_run_session "$1" "$(print_chats_folder)/$2" "$JOURNAL_PROJECT_ROOT") || return 0
    printf '%s\n' "$session" > "$1/resumed"
    ! command -v carry_session_folder > /dev/null || carry_session_folder "$1" "$(print_chats_folder)/$2" || :
}

# What the user chose in the driver itself, in the last run of the chat, stays chosen: copy_previous_choices <config> <run>
copy_previous_choices() {
    case "$2" in '' | *[!0-9A-Za-z]*) return 0 ;; esac
    ! command -v copy_run_choices > /dev/null || copy_run_choices "$1" "$(print_chats_folder)/$2" || :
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
    chmod 0755 "$JOURNAL_BUNDLE/bin/journal-command-executor" "$JOURNAL_BUNDLE/programs/docker" \
        "$JOURNAL_BUNDLE/programs/pkill" "$JOURNAL_BUNDLE/programs/killall" || return 1
    prepare_driver "$config" "$origin" || return 1
    printf '%s\n' "$config"
)

# Each chat's home lies in the project's own .journal, under the linked server's folder, which the link keeps out of git.
print_chats_folder() {
    printf '%s/chats\n' "$JOURNAL_SERVER_FOLDER"
}

# The words the driver starts with, quoted for the shell to read back: those of the user without the model, the effort, the
# permissions and the session, which the journal gives itself. All after `--` stays as it is.
print_wanted_words() {
    local remaining first argument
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
            --continue) ;;
            -c)
                if [ "$remaining" -gt 0 ] && is_setting "$1"; then
                    set -- "$@" "$argument" "$1"
                    shift
                    remaining=$((remaining - 1))
                fi
                ;;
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

    quote_words "$@"
}

# Ends what a run that is stopped from outside left behind: its turn, its processes and its commands. The commits of the
# turn come home from another machine all the same.
end_stopped_run() {
    end_headless_turn
    if [ "${JOURNAL_HEADLESS:-}" = yes ] && [ -n "${JOURNAL_MACHINE_RUN:-}" ]; then
        return_machine_branch "$JOURNAL_MACHINE_RUN" || :
    fi
    end_left_processes "$1"
    forget_run "$1"
    end_commands_beside "$1"
    end_chat_run "$1"
}

# Runs the driver until it ends. The web flag, blank for an agent that opens web pages, stays apart from the flags the
# driver's file gets, as that one counts them:
# run_driver <driver> <chat folder> <token> <model> <effort> <skip flag> <web flag> [the user's flags...]
run_driver() {
    local driver=$1 config=$2 model=$4 effort=$5 skip_flag=$6 wanted outside status failure=''
    local JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_CONTEXT_USAGE_READER JOURNAL_WEB_FLAG JOURNAL_COMMANDS_FOLDER
    local WITH_FLAGS
    JOURNAL_TOKEN=$3
    JOURNAL_ORIGIN_FILE="$JOURNAL_SERVER_FOLDER/origin"
    JOURNAL_CONTEXT_USAGE_READER=$(print_usage_reader)
    JOURNAL_WEB_FLAG=$7
    shift 7
    export JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_CONTEXT_USAGE_READER
    # The commands of this chat are found by what they leave here; the driver itself is no part of a command.
    JOURNAL_COMMANDS_FOLDER="$config/commands"
    export JOURNAL_COMMANDS_FOLDER
    mkdir -p "$JOURNAL_COMMANDS_FOLDER"
    unset JOURNAL_SEGMENT

    wanted=$(print_wanted_words "$@") || exit 1
    eval "set -- $wanted"

    # The display watches the screens a driver can show before it starts, and answers those its file knows.
    export JOURNAL_CHAT_FOLDER="$config" JOURNAL_SCREEN_DRIVER="$driver"

    unset JOURNAL_LAUNCHER_PID
    if [ "${JOURNAL_HEADLESS:-}" != yes ]; then
        export JOURNAL_LAUNCHER_PID="$$"
        take_flags "$config" "$driver" "$@"
        eval "set -- $WITH_FLAGS"
        ! has_own_flags "$@" || report_own_flags
    fi
    # The start screen's switch decides, and the driver gets its own spelling of the flag once.
    [ -z "$skip_flag" ] || set -- "$skip_flag" "$@"
    cd "$JOURNAL_PROJECT_ROOT" || stop_unconfigured
    remove_work_folder
    outside=${TMPDIR:-}
    enter_temporary_folder "$config"
    # Ctrl-C belongs to the driver; a closed terminal or a stop still ends the chat's run.
    trap ':' INT
    trap 'end_stopped_run "$config"; exit 129' HUP TERM
    if [ "${JOURNAL_HEADLESS:-}" = yes ]; then
        if [ -n "${JOURNAL_MACHINE_RUN:-}" ]; then
            : > "$JOURNAL_MACHINE_RUN/started"
        fi
        run_headless "$driver" "$config" "$model" "$effort" "$@"
        if [ -n "${JOURNAL_MACHINE_RUN:-}" ]; then
            return_machine_branch "$JOURNAL_MACHINE_RUN" || :
        fi
        end_left_processes "$config"
        forget_run "$config"
        leave_temporary_folder "$outside"
        sh "$JOURNAL_BUNDLE/end-commands.sh" --ended "$config" > /dev/null 2>&1
        end_chat_run "$config" "$HEADLESS_FAILURE" "${HEADLESS_REFUSED_ACCOUNT:-}"
        exit 0
    fi
    if pull_turn_login; then
        run_provider "$config" "$model" "$effort" "$@"
        status=$?
        failure=$(print_start_failure "$config" "$status") || failure=
    else
        failure=$(read_login_refusal)
        printf '%s\n' "$failure" >&2
        status=1
    fi
    AGENT_LOGIN=
    end_left_processes "$config"
    forget_run "$config"
    leave_temporary_folder "$outside"
    end_commands_beside "$config"
    if [ -n "$failure" ] && { [ "${STARTS_AGAIN:-}" = yes ] || [ -e "$config/login-refused" ]; }; then
        return_to_account "$config" "$failure" || :
    else
        end_chat_run "$config"
    fi
    [ ! -s "$config/restart" ] || start_again "$config"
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

# The run the token was made for ends, so the chat shows offline at once; closing twice does no harm. The parent
# of an agent that could not go on gets the reason: end_chat_run <chat folder> [why]
end_chat_run() {
    local origin stopped=''
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || return 1
    [ -z "$1" ] || IFS= read -r stopped 2>/dev/null < "$1/stopped-processes" || :
    local usage=
    if [ -n "$1" ] && command -v gather_usage > /dev/null; then
        gather_usage "$1"
        [ ! -s "$1/usage.sending" ] || usage=$1/usage.sending
    fi
    if [ -n "${2:-}" ]; then
        send_signed "$JOURNAL_TOKEN" --fail --max-time 10 --retry 999999 --retry-delay 2 --retry-connrefused \
            --data-urlencode "failure=$2" --data-urlencode "stoppedProcesses=$stopped" \
            ${3:+--data-urlencode "refusedAccount=$3"} ${HEADLESS_NO_ROOM:+--data-urlencode "noRoom=1"} \
            ${usage:+--data-urlencode "usage@$usage"} --output /dev/null \
            "$origin/terminal/sessions/end"
        return
    fi
    send_signed "$JOURNAL_TOKEN" --fail --max-time 10 --data-urlencode "failure=${2:-}" \
        --data-urlencode "stoppedProcesses=$stopped" ${usage:+--data-urlencode "usage@$usage"} --output /dev/null \
        "$origin/terminal/sessions/end"
}
