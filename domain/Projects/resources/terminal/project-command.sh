#!/bin/sh
# Starts the journal's client for the nearest linked folder, once the user has linked that folder to that journal or says
# so on the screen: a folder somebody else made may hold a link of its own.
#   JOURNAL_BUNDLE=<client> JOURNAL_START_FOLDER=<folder> project-command.sh [--server <name>] [<arguments>]
set +x
set -u

main() {
    local project requested= server origin key machine driver
    PATH="${JOURNAL_BUNDLE%/*}/bin:$PATH"
    JOURNAL_TEXTS="$JOURNAL_BUNDLE/texts.tsv"
    export PATH JOURNAL_TEXTS
    load_libraries
    # A folder named after the program is where the chat works, from wherever it is typed.
    case "${1:-}" in
        claude | codex)
            case "${2:-}" in
                /* | ./* | ../* | . | ..)
                    JOURNAL_START_FOLDER=$(cd -P -- "$2" 2> /dev/null && pwd -P) ||
                        { print_text stub.folder_missing folder "$2" >&2; exit 1; }
                    driver=$1
                    shift 2
                    set -- "$driver" "$@" ;;
            esac ;;
    esac
    if ! project=$(find_linked_folder "$JOURNAL_START_FOLDER"); then
        machine="${XDG_CONFIG_HOME:-$HOME/.config}/journal/connect"
        if [ "$#" -eq 0 ] && [ -f "$machine/connect-window.sh" ]; then
            exec sh "$machine/connect-window.sh" "$machine/machine.json" --home
        fi
        stop_not_connected
    fi
    if [ "${1:-}" = --server ]; then
        [ "$#" -ge 2 ] || { print_text stub.server_name >&2; exit 2; }
        requested=$2
        shift 2
    fi
    server=$(choose_server "$project/.journal" "$requested") || exit 1
    origin=$(cat "$server/origin") || exit 1
    key=$(cat "$server/key") || exit 1
    case "$origin" in http://*|https://*) ;; *) exit 1 ;; esac
    # The address is shown before anything else is done with it, so it holds no character a terminal acts on.
    case "$origin" in *[!][A-Za-z0-9.:/_~%-]*) exit 1 ;; esac
    case "$key" in *[!0-9a-f]*) exit 1 ;; esac
    [ "${#key}" -eq 64 ] || exit 1
    require_known_link "$project" "${server##*/}" "$origin"
    JOURNAL_PROJECT_ROOT=$project JOURNAL_SERVER_FOLDER=$server \
        exec sh "$JOURNAL_BUNDLE/launcher.sh" "$@"
}

load_libraries() {
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/texts.sh"
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/linked-folders.sh"
}

# The folder, or the nearest one above it, that is linked to a journal.
find_linked_folder() {
    local folder=$1
    while :; do
        if [ -n "$(list_linked_names "${folder%/}/.journal")" ]; then
            printf '%s\n' "$folder"
            return 0
        fi
        [ "$folder" != / ] || return 1
        folder=${folder%/*}
        [ -n "$folder" ] || folder=/
    done
}

# Says how to link a folder: on a screen when a user is at the terminal, else in one line.
stop_not_connected() {
    if has_user; then
        show_for_folder folder-not-connected "$JOURNAL_START_FOLDER" '' < /dev/tty > /dev/null 2> /dev/tty || :
    else
        print_text stub.not_connected >&2
    fi
    exit 1
}

# Goes on only for a folder and a journal the user linked on this machine. One linked before such links were noted is asked
# about once; a folder that names another address than the one noted is refused.
require_known_link() {
    local project=$1 name=$2 origin=$3 noted
    noted=$(read_linked_origin "$project" "$name")
    [ "$noted" != "$origin" ] || return 0
    if [ -n "$noted" ]; then
        print_text stub.changed_address folder "$project" address "$origin" >&2
        exit 1
    fi
    if ! has_user; then
        print_text stub.unknown_folder folder "$project" address "$origin" >&2
        exit 1
    fi
    show_for_folder unknown-folder "$project" "$origin" < /dev/tty > /dev/null 2> /dev/tty || exit 1
    note_linked_folder "$project" "$name" "$origin" || exit 1
}

has_user() {
    ( : < /dev/tty ) 2> /dev/null
}

# The client's screen about the folder and the journal's address; ends as the screen does.
show_for_folder() (
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
    # shellcheck disable=SC2064
    trap "rm -f -- '$values'" EXIT
    HOME=/dev/null jq -n --arg folder "$2" --arg journal "$3" '{folder: $folder, journal: $journal}' > "$values" || exit 1
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/menu.sh"
    run_one_screen "$JOURNAL_BUNDLE/offline/$1.json" "$values"
)

is_linked_server() {
    [ ! -L "${1%/*}" ] && [ -d "$1" ] && [ ! -L "$1" ] && [ -f "$1/origin" ] && [ ! -L "$1/origin" ] &&
        [ -f "$1/key" ] && [ ! -L "$1/key" ]
}

# The linked journal to start: the one named with --server, the only one, or the one chosen on the client's screen.
choose_server() {
    local folder=$1 requested=$2 names chosen
    if [ -n "$requested" ]; then
        case "$requested" in
            .*|*/*) ;;
            *) if is_linked_server "$folder/$requested"; then
                   printf '%s\n' "$folder/$requested"
                   return
               fi ;;
        esac
        print_text stub.not_linked server "$requested" >&2
        return 1
    fi

    names=$(list_linked_names "$folder")
    if is_linked_server "$folder/$names"; then
        printf '%s\n' "$folder/$names"
        return 0
    fi

    if ! has_user; then
        print_text stub.several_journals >&2
        return 1
    fi
    chosen=$(show_servers "$folder") || return 1
    is_linked_server "$folder/$chosen" || return 1
    printf '%s\n' "$folder/$chosen"
}

# The client's screen of the linked journals, one row each; prints the name chosen, and nothing on Esc.
show_servers() {
    local folder=$1 work status=0
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    cp "$JOURNAL_BUNDLE/offline/choose-server.json" "$work/screen.json" &&
        list_linked_names "$folder" | HOME=/dev/null jq -R -s --arg project "$(basename "${folder%/.journal}")" \
            '{project: $project, servers: [split("\n")[] | select(. != "") | {name: .}]}' > "$work/values.json" ||
        status=1
    if [ "$status" -eq 0 ]; then
        show_screen "$work" || status=1
    fi
    rm -rf -- "$work"
    return "$status"
}

# The screen in the folder, drawn by the client's menu library.
show_screen() {
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/menu.sh"
    run_screen "$1/screen.json" "$1/values.json"
}

# A journal chosen on the list: its name is printed, and the list ends.
action_choose_server() {
    action_value "$1" server
}

list_linked_names() {
    local candidate
    for candidate in "$1"/*; do
        is_linked_server "$candidate" && printf '%s\n' "${candidate##*/}"
    done
    return 0
}

main "$@"
