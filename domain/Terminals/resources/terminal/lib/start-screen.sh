# The start screen of a new chat: showing it, what a choice on it does, and the values it ends with.

# The addresses of the start screen and of the folder's files on it.
START_SCREEN=/terminal/menus/v1/start

# The start screen the journal sends for this folder, checked before it is drawn and read again while it is open; a row
# opens its list, and Start prints the chosen driver, account, model and effort as JSON. Without a user at the terminal
# nothing is shown or printed.
show_start_screen() {
    local origin=$1 key=$2 address=$3 folder refresher status posted START_FOLDER
    has_menu_terminal || return 0
    require_safe_origin "$origin"
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
    fetch_screen "$origin" "$key" "$address" "$folder/screen.json" 20 || stop_for_first_screen "$?"
    cp "$folder/screen.json" "$folder/good.json"
    printf '{"read":0}\n' > "$folder/values.json"
    START_FOLDER=$folder
    # Nothing of the refresher belongs on the screen; it is stopped in the middle of a look.
    refresh_screen "$origin" "$key" "$folder" > /dev/null 2>&1 &
    refresher=$!
    while :; do
        status=0
        read_machine_window_status "$folder/values.json.more"
        run_screen "$folder/screen.json" "$folder/values.json" || status=$?
        [ "$status" -ne 0 ] || status=$(HOME=/dev/null jq -r '.ended // 0' "$folder/values.json")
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
            *) replace_with_offline_screen "$folder" ;;
        esac
    done
    kill "$refresher" 2> /dev/null || :
    # The shell of a Mac says on the terminal that it ended, unless it is waited for.
    wait "$refresher" 2> /dev/null || :
    if [ -s "$folder/continued" ]; then
        cat "$folder/continued"
        rm -rf -- "$folder"
        return 0
    fi
    rm -rf -- "$folder"
    [ "$status" = 0 ] || end_start_screen "$status"
}

# The start screen shows the worker on this machine as a separate row.
read_machine_window_status() {
    local values=$1 machine="${XDG_CONFIG_HOME:-$HOME/.config}/journal/connect"
    [ -s "$machine/machine.json" ] && [ -s "$machine/state/dashboard.json" ] || return 0
    HOME=/dev/null jq -ce '{machine_status: ([.label, (.active // 0 | tostring)] | join(" · "))}' \
        "$machine/state/dashboard.json" > "$values"
}

action_open_machine_window() {
    local machine="${XDG_CONFIG_HOME:-$HOME/.config}/journal/connect"
    [ ! -f "$machine/connect-window.sh" ] || sh "$machine/connect-window.sh" "$machine/machine.json" < /dev/tty > /dev/tty 2> /dev/tty
    return 3
}

# Sends Start with the values of the screen the user saw, not of one read since.
post_start() {
    local folder=$3 saw=$3/values.json.seen made=$3/start.json
    [ -f "$saw" ] || printf '{}\n' > "$saw"
    rm -f -- "$folder/action.json"
    HOME=/dev/null jq --slurpfile seen "$saw" '($seen[0] // {}) as $saw | if $saw | has("revision") then .values = $saw else . end' \
        "$folder/screen.json" > "$made" || return 1
    post_choice "$1" "$2" "$START_SCREEN" start start "$made" "$folder/action.json" "$folder/values.json.typed"
}

# The values the journal answered Start with, with the earlier session the chat carries on when one was chosen.
print_start_values() {
    local resumed
    resumed=$(cat "$1/resumed" 2> /dev/null || :)
    HOME=/dev/null jq -c --arg resumed "$resumed" '.values + (if $resumed == "" then {} else {resume: $resumed} end)' "$1/action.json"
}

# The start screen the journal answered a refused start with, such as the changed choices with their notice, is shown in
# its place with what was typed kept; without one the screen stays as it was.
show_refused_start() {
    [ -f "$1/action.json" ] || return 0
    keep_typed_fields "$1/action.json" "$1/values.json.typed"
    replace_screen "$1/action.json" "$1/screen.json"
    # The refresher reads the last good screen at any moment, so it is copied beside it and moved there whole.
    cp "$1/screen.json" "$1/good.chosen"
    mv "$1/good.chosen" "$1/good.json"
}

# A start screen that ends without a start: Esc and leaving it end quietly, any other end says why.
end_start_screen() {
    case "$1" in
        1 | 130) return 130 ;;
        *) stop_for_screen "$1" ;;
    esac
}

# C on the start screen: the chats of the project; one chosen there goes on as journal chat <id> does.
action_continue_conversation() {
    continue_chat "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" > "$START_FOLDER/continued" || :
    [ -s "$START_FOLDER/continued" ] || return 3
}

# S on the start screen: the chosen driver's earlier sessions of this folder. One that ran in a chat goes on in that chat,
# as journal chat <id> does; one that never did, or whose chat is deleted, is carried on by the chat that starts at once.
action_resume_session() {
    local driver session run status=0
    driver=$(HOME=/dev/null jq -r '.values.driver // empty' "$START_FOLDER/screen.json")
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
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    if list_driver_sessions "$JOURNAL_PROJECT_ROOT" > "$folder/values.json"; then
        cp "$JOURNAL_BUNDLE/offline/driver-sessions.json" "$folder/screen.json"
        choice=$(run_one_screen "$folder/screen.json" "$folder/values.json" < /dev/tty 2> /dev/tty) || choice=
    fi
    rm -rf -- "$folder"
    printf '%s\n' "$choice" | HOME=/dev/null jq -er '.key | select(. != null and . != "")'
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

# The start screen's address with what was named on the command line, so it opens with that chosen, and with the notice
# it shows, such as a chat that could not be registered.
start_address() {
    printf '%s\n' "$START_SCREEN" | HOME=/dev/null jq -rR --arg driver "$1" --arg model "$2" --arg effort "$3" --arg notice "$4" \
        --arg skip "${5:-}" --arg name "${6:-}" --arg git "${7:-}" \
        --arg installed "${8:-}" -f "$JOURNAL_BUNDLE/screen-address.jq"
}

# The start screen again with everything chosen before, saying that the journal did not register the chat.
start_address_again() {
    printf '%s\n' "$START_SCREEN" | HOME=/dev/null jq -rR --argjson values "$1" --arg notice not-registered -f "$JOURNAL_BUNDLE/screen-address.jq"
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

# One value the start screen's choices hold, or nothing.
start_value() {
    [ -n "$1" ] || return 0
    printf '%s\n' "$1" | HOME=/dev/null jq -r --arg name "$2" '.[$name] // ""'
}

# Reads every value a start uses into START_<NAME> at once, as each program waits its turn on a busy machine; the same
# values are read once: load_start_values <values>
load_start_values() {
    [ "${START_LOADED:-}" != "$1" ] || return 0
    START_DRIVER='' START_DRIVER_LABEL='' START_LOGIN_KEY='' START_BRANCH='' START_START_BRANCH='' START_TOKEN=''
    START_SESSION='' START_DELIVERY_METHOD='' START_COMPACT_WINDOW='' START_RESUME='' START_PREVIOUS_RUN=''
    START_MODEL='' START_EFFORT='' START_SKIP_FLAG='' START_WEB_FLAG='' START_FOLDER='' START_EXTRA_FILES=''
    START_OTHER_MODELS='' START_START_COMMIT=''
    eval "$(printf '%s\n' "$1" | HOME=/dev/null jq -r 'to_entries[] | select(.key | test("^[A-Za-z]+$"))
        | "START_\(.key | gsub("(?<c>[A-Z])"; "_\(.c)") | ascii_upcase)=\(.value // "" | tostring | @sh)"')"
    START_LOADED=$1
}

# What the start screen would start with, for a start without a user at the terminal; a driver the journal does not
# offer starts nothing.
read_start_values() {
    local origin=$1 key=$2 address=$3 driver=$4 model=$5 effort=$6 file status=0 values
    require_safe_origin "$origin"
    file=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    fetch_screen "$origin" "$key" "$address" "$file" 20 || status=$?
    values=$(HOME=/dev/null jq -c '.values' "$file" 2> /dev/null) || values=
    rm -f -- "$file"
    [ "$status" = 0 ] || stop_for_first_screen "$status"
    if [ -n "$driver" ] && [ "$(start_value "$values" driver)" != "$driver" ]; then
        print_text launcher.no_driver driver "$driver" >&2
        return 2
    fi
    # Without a screen nothing else is chosen, so the model and effort given on the command line are used as they are.
    printf '%s\n' "$values" | HOME=/dev/null jq -c --arg model "$model" --arg effort "$effort" \
        'if $model == "" then . else .model = $model end | if $effort == "" then . else .effort = $effort end'
}

# What the chat starts with as JSON: what was chosen, its name, and the options given on the command line, which win.
build_chat_values() {
    printf '%s\n' "$1" | HOME=/dev/null jq -c --arg name "$(default_name)" -f "$JOURNAL_BUNDLE/chat-values.jq"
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
