# The chats that run in this folder: noting one while it runs, and the settings of one from another terminal.

# The run's token and folder stay in its own chat folder while it runs, so journal settings in another terminal of
# this user can open its settings.
remember_run() (
    umask 077
    printf '%s' "$2" > "$1/token"
    # Kept after the run ends, so the agent starts again where its session is.
    printf '%s\n' "$JOURNAL_PROJECT_ROOT" > "$1/folder"
    HOME=/dev/null jq -n --arg folder "$JOURNAL_PROJECT_ROOT" --argjson pid "$$" --arg driver "$3" --arg started "$(date '+%H:%M')" \
        --arg born "$(print_born "$$")" \
        '{folder: $folder, pid: $pid, driver: $driver, started: $started, born: $born}' > "$1/running.json"
)

# When the program of the number started, as the system says it; nothing when none runs under it.
print_born() {
    local stat
    # Linux says it in a file, which a container without ps has too.
    if { read -r stat < "/proc/$1/stat"; } 2> /dev/null; then
        # shellcheck disable=SC2086
        set -- ${stat##*) }
        printf '%s' "${20}"
        return
    fi
    LC_ALL=C ps -o lstart= -p "$1" 2> /dev/null
}

# Whether the program of the chat folder's run still lives, such as one of a laptop that only went quiet.
is_program_alive() {
    local pid born now
    # A turn has a process group of its own, which goes on when its launcher is killed.
    ! is_turn_alive "$1" || return 0
    [ -f "$1/running.json" ] || return 1
    pid=$(HOME=/dev/null jq -r '.pid // empty' "$1/running.json" 2> /dev/null)
    case "$pid" in '' | *[!0-9]*) return 1 ;; esac
    kill -0 "$pid" 2> /dev/null || return 1
    born=$(HOME=/dev/null jq -r '.born // empty' "$1/running.json" 2> /dev/null)
    now=$(print_born "$pid")
    [ -z "$born" ] || [ -z "$now" ] || [ "$born" = "$now" ]
}

# Whether the process group of the chat folder's turn lives. Once the machine gave its number to another program, that
# one started at another time.
is_turn_alive() {
    local group born now
    { read -r group born < "$1/turn-group"; } 2> /dev/null || return 1
    case "$group" in '' | *[!0-9]*) return 1 ;; esac
    kill -0 "-$group" 2> /dev/null || return 1
    # Read as the file is, as a Mac ends the time with spaces.
    read -r now << BORN
$(print_born "$group")
BORN
    [ -z "$born" ] || [ -z "$now" ] || [ "$born" = "$now" ]
}

# A driver with a sign-in in the chat folder takes it out with the run; one it cannot bring to the user stays there.
forget_run() {
    rm -f -- "$1/token" "$1/running.json"
    ! command -v release_sign_in > /dev/null || release_sign_in "$1" || :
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
        folder=$(HOME=/dev/null jq -r '.folder' "$config/running.json") || continue
        pid=$(HOME=/dev/null jq -r '.pid' "$config/running.json") || continue
        [ "$folder" = "$JOURNAL_PROJECT_ROOT" ] && kill -0 "$pid" 2> /dev/null && printf '%s\n' "$config"
    done
}

# A list of the conversations running here, by when each started; prints the chat folder of the one chosen.
choose_running_chat() {
    local folder choice=
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    if write_running_chats "$1" "$folder"; then
        choice=$(run_one_screen "$folder/screen.json" "$folder/values.json" < /dev/tty 2> /dev/tty) || choice=
    fi
    rm -rf -- "$folder"
    printf '%s\n' "$choice" | HOME=/dev/null jq -er '.key | select(. != null and . != "")'
}

# The values of the running conversations screen: the project's name and what each conversation is; the screen itself
# says how a row shows.
write_running_chats() {
    local config
    for config in $1; do
        HOME=/dev/null jq -c --arg key "$config" '{key: $key, driver, started}' "$config/running.json"
    done | HOME=/dev/null jq -s --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" '{project: $project, running: .}' > "$2/values.json" &&
        cp "$JOURNAL_BUNDLE/offline/running-conversations.json" "$2/screen.json"
}
