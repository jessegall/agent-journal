#!/bin/sh
# Starts the agents of closed terminals that wait for this machine, without a window, in the folder and session each had.
# A program notified of one runs it: the waiter beside a terminal, or a service of the journal on this machine.
set -u

JOURNAL_BUNDLE=$(cd "$(dirname "$0")" && pwd)

. "$JOURNAL_BUNDLE/lib/signed-request.sh"
. "$JOURNAL_BUNDLE/lib/digest.sh"
. "$JOURNAL_BUNDLE/lib/linked-folders.sh"
. "$JOURNAL_BUNDLE/lib/machine-mark.sh"
. "$JOURNAL_BUNDLE/lib/texts.sh"
. "$JOURNAL_BUNDLE/lib/headless.sh"
. "$JOURNAL_BUNDLE/lib/running-chats.sh"
. "$JOURNAL_BUNDLE/lib/login-path.sh"

# What this script can start, which the journal reads before it offers a start: 2 takes a chat that never had a program.
START_LEVEL=2

main() {
    local folder name origin tab
    # An older folder worker starts this script itself.
    if [ -n "${JOURNAL_STARTS_REQUEST:-}" ] && [ -z "${JOURNAL_LOGIN_PATH_FILE:-}" ]; then
        : > "$JOURNAL_STARTS_REQUEST"
        return
    fi
    JOURNAL_TEXTS="$JOURNAL_BUNDLE/texts.tsv"
    [ -f "$(print_linked_folders_file)" ] || return 0
    is_due_to_ask "${1:-}" || return 0
    PATH=$(print_terminal_path "${XDG_DATA_HOME:-$HOME/.local/share}/journal/bin")
    export PATH
    command -v jq > /dev/null 2>&1 || return 1
    tab=$(printf '\t')
    while IFS=$tab read -r folder name origin; do
        may_start_in "$folder" || continue
        take_starts_of "$folder/.journal/$name" "$origin"
    done < "$(print_linked_folders_file)"
}

# Whether agents may be started in the folder: any linked one for a terminal, and for the folder service only those its
# user allowed, one to a line in JOURNAL_STARTS_FOLDERS: may_start_in <folder>
may_start_in() {
    [ -n "${JOURNAL_STARTS_FOLDERS+set}" ] || return 0
    case "
$JOURNAL_STARTS_FOLDERS
" in *"
$1
"*) return 0 ;; esac
    return 1
}

# Whether a start was asked since it last asked, or it last asked long enough ago, so a start this machine cannot take
# is not asked about over and over: is_due_to_ask <the number of the newest asked start, blank when the journal gave none>
is_due_to_ask() {
    local noted=$1 stamp now last asked=''
    # The service asks for fewer folders than a terminal does, so each keeps its own time.
    stamp="${XDG_DATA_HOME:-$HOME/.local/share}/journal/starts-asked${JOURNAL_STARTS_FOLDERS+-allowed}"
    now=$(date +%s)
    last=$(cat "$stamp" 2> /dev/null) || last=0
    case "$last" in '' | *[!0-9]*) last=0 ;; esac
    { read -r asked < "$stamp.noted"; } 2> /dev/null || :
    [ "$((now - last))" -ge 20 ] || { [ -n "$noted" ] && [ "$noted" != "$asked" ]; } || return 1
    mkdir -p "${stamp%/*}" && printf '%s\n' "$now" > "$stamp" && printf '%s\n' "$noted" > "$stamp.noted"
}

# Takes what waits for the user of one linked folder: take_starts_of <server folder> <the address the user linked>
take_starts_of() {
    local origin key chat previous version
    [ -s "$1/origin" ] && [ -s "$1/key" ] || return 0
    origin=$(cat "$1/origin")
    # The key goes to the address its user linked the folder to, and nowhere else.
    [ "$origin" = "$2" ] || return 0
    key=$(cat "$1/key")
    case "$key" in *[!0-9a-f]*) return 0 ;; esac
    print_asker_lines "$origin" | send_signed_lines "$key" --fail --max-time 20 --max-filesize 65536 --request POST \
        --header 'Accept: application/json' "$origin/terminal/starts" 2> /dev/null |
        HOME=/dev/null jq -r '.starts[]? | "\(.chat) \(.previousRun) \(.version)"' | while read -r chat previous version; do
        take_start "$origin" "$key" "$chat" "$previous" "$version" "$1"
    done
}

# The lines for curl's standard input that say which machine asks and what it can start: print_asker_lines <address>
print_asker_lines() {
    print_machine_mark_line "$1"
    printf 'header = "Journal-Start-Level: %s"\n' "$START_LEVEL"
}

# Takes one start, only when this machine holds its session and the program of its last run is gone:
# It starts only in the folder whose key asked: take_start <origin> <key> <chat> <previous run> <version> <server folder>
take_start() {
    local server=$6 earlier project token digest values
    case "$3" in *[!0-9a-z]*) return 0 ;; esac
    # A dash is a new chat: it has no earlier run here and starts in the linked folder itself.
    if [ "$4" = - ]; then
        earlier=
        project=${server%/.journal/*}
    else
        case "$4" in *[!0-9a-z]*) return 0 ;; esac
        earlier="$server/chats/$4"
        [ -d "$earlier" ] || return 0
        ! is_program_alive "$earlier" || return 0
        project=$(cat "$earlier/folder" 2> /dev/null) || project=${server%/.journal/*}
    fi
    token=$(od -An -N32 -tx1 /dev/urandom | tr -d ' \n')
    digest=$(printf '%s' "$token" | sha256_of)
    values=$(print_machine_mark_line "$1" | send_signed_lines "$2" --fail --write-out '\n%{http_code}' \
        --max-time 20 --max-filesize 65536 --header 'Accept: application/json' --data-urlencode "previousRun=$4" \
        --data-urlencode "version=$5" --data-urlencode "token_digest=$digest" "$1/terminal/starts/$3" \
        2> /dev/null) || {
        # 409 says another program took it. Without an answer the journal offers it again when it did take it.
        [ "${values##*[!0-9]}" = 409 ] || print_text launcher.start_unanswered chat "$3" >> "$server/subagents.log"
        return 0
    }
    values=${values%???}
    # Both go on the standard input, so neither stands among the words of a program.
    values=$(printf '%s\n"%s"\n' "$values" "$token" | HOME=/dev/null jq -ecs '.[1] as $token | .[0] | .token = $token') || return 0
    if [ ! -d "$project" ]; then
        end_start "$1" "$token" "$(print_text launcher.folder_gone folder "$project")"
        return 0
    fi
    # The agent can write the file that names its folder, and a run without a window takes no limits its user once gave
    # that terminal.
    if ! is_folder_of_project "$project" "${server%/.journal/*}" ||
        { [ -n "$earlier" ] && { has_narrowing_flags "$earlier" || has_permission_rules "$earlier"; }; }; then
        end_start "$1" "$token" "$(print_text launcher.needs_terminal)"
        return 0
    fi
    local JOURNAL_SERVER_FOLDER=$server JOURNAL_PROJECT_ROOT=$project JOURNAL_TEXTS="$JOURNAL_BUNDLE/texts.tsv"
    # A user's chat stays reachable as in a terminal: its launcher outlives its turns.
    local JOURNAL_KEEPS_RUN=yes
    (
        apply_login_path
        export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT JOURNAL_TEXTS JOURNAL_KEEPS_RUN
        unset JOURNAL_MACHINE_RUN JOURNAL_CHAT_FOLDER JOURNAL_STARTS_FOLDERS JOURNAL_STARTS_REQUEST JOURNAL_LOGIN_PATH_FILE
        forget_surroundings
        start_apart '' "$values"
    )
}

# Uses the service's login PATH for a start the machine accepted.
apply_login_path() {
    local login
    [ -n "${JOURNAL_LOGIN_PATH_FILE:-}" ] || return 0
    login=$(read_login_path "$JOURNAL_LOGIN_PATH_FILE") || return 0
    [ -n "$login" ] || return 0
    PATH=$(print_terminal_path "${XDG_DATA_HOME:-$HOME/.local/share}/journal/bin" "$login")
    export PATH
}

# Ends the run it took and cannot start, with the reason: end_start <origin> <token> <reason>
end_start() {
    send_signed "$2" --fail --max-time 20 --output /dev/null --data-urlencode "failure=$3" "$1/terminal/sessions/end"
}


# Whether the chat folder keeps flags its user started the driver with that may limit what it does: any but the ones
# that only skip the permission questions.
has_narrowing_flags() {
    local file
    for file in "$1"/flags-*.json; do
        [ -f "$file" ] || continue
        HOME=/dev/null jq -e 'any(.[]; IN("--dangerously-skip-permissions", "--dangerously-bypass-approvals-and-sandbox", "--yolo") | not)' \
            "$file" > /dev/null 2>&1 && return 0
    done
    return 1
}

# Whether the folder is the linked one, lies in it, or is a Git worktree of it by the worktree's own word:
# is_folder_of_project <folder> <linked folder>
is_folder_of_project() {
    local folder linked shared own
    folder=$(cd -P -- "$1" 2> /dev/null && pwd -P) && linked=$(cd -P -- "$2" 2> /dev/null && pwd -P) || return 1
    case "$folder/" in "$linked"/*) return 0 ;; esac
    shared=$(print_git_folder "$folder" --git-common-dir) && own=$(print_git_folder "$folder" --git-dir) || return 1
    [ "$own" != "$shared" ] && [ "$shared" = "$(print_git_folder "$linked" --git-common-dir)" ]
}

# The Git folder of a folder, as a full path: print_git_folder <folder> <--git-dir | --git-common-dir>
print_git_folder() (
    cd -P -- "$1" 2> /dev/null && cd -P -- "$(git rev-parse "$2" 2> /dev/null || printf /dev/null)" 2> /dev/null && pwd -P
)

# Whether the settings of the chat folder hold rules its user gave with /permissions, or cannot be read.
has_permission_rules() {
    [ -f "$1/settings.json" ] || return 1
    ! HOME=/dev/null jq -e '[.permissions.deny, .permissions.ask] | map(. // []) | add | length == 0' "$1/settings.json" > /dev/null 2>&1
}

# Leaves the agent only the home, the path, the language, the user and the journal's own names, and nothing of the
# terminal it happens to start from.
forget_surroundings() {
    local name
    for name in $(HOME=/dev/null jq -nr 'env | keys[] | select(test("^[A-Za-z_][A-Za-z0-9_]*$"))'); do
        case "$name" in
            HOME | PATH | USER | LOGNAME | SHELL | TERM | TMPDIR | LANG | LANGUAGE | LC_* | XDG_* | JOURNAL_*) ;;
            *) unset "$name" 2> /dev/null ;;
        esac
    done
}

main "$@"
