#!/bin/sh
# Journal linked project script. Selects a server in .journal and runs the journal's client installed on this machine.
set +x
set -u

main() {
    local project folder requested server origin key client
    project=$(cd -P "$(dirname "$0")/.." && pwd -P) || exit 1
    folder="$project/.journal"
    requested=
    client=$(installed_client) || stop_uninstalled
    PATH="${client%/*}/bin:$PATH"
    JOURNAL_TEXTS="$client/texts.tsv"
    export PATH JOURNAL_TEXTS
    # shellcheck disable=SC1091
    . "$client/lib/texts.sh"
    if [ "${1:-}" = --server ]; then
        [ "$#" -ge 2 ] || { text_of stub.server_name >&2; exit 2; }
        requested=$2
        shift 2
    fi
    server=$(choose_server "$folder" "$requested" "$client") || exit 1
    origin=$(cat "$server/origin") || exit 1
    key=$(cat "$server/key") || exit 1
    case "$origin" in http://*|https://*) ;; *) exit 1 ;; esac
    case "$key" in *[!0-9a-f]*) exit 1 ;; esac
    [ "${#key}" -eq 64 ] || exit 1
    JOURNAL_PROJECT_ROOT=$project JOURNAL_SERVER_FOLDER=$server JOURNAL_BUNDLE=$client \
        exec sh "$client/launcher.sh" "$@"
}

# The client the installer or a folder's link put on this machine, which current names.
installed_client() {
    local clients commit
    clients="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    commit=$(cat "$clients/current" 2> /dev/null) || return 1
    case "$commit" in *[!0-9a-f]* | '') return 1 ;; esac
    [ -f "$clients/$commit/launcher.sh" ] || return 1
    printf '%s\n' "$clients/$commit"
}

stop_uninstalled() {
    # A text before the journal's files are on this machine, so no texts file can hold it.
    printf '%s\n' "journal: the journal's files are not installed on this machine; run the folder's link line from the project page again." >&2
    exit 1
}

is_linked_server() {
    [ -d "$1" ] && [ ! -L "$1" ] && [ -f "$1/origin" ] && [ ! -L "$1/origin" ] &&
        [ -f "$1/key" ] && [ ! -L "$1/key" ]
}

# The linked journal to start: the one named with --server, the only one, or the one chosen on the client's screen.
choose_server() {
    local folder=$1 requested=$2 client=$3 candidate count=0 chosen=
    if [ -n "$requested" ]; then
        case "$requested" in
            .*|*/*) ;;
            *) if is_linked_server "$folder/$requested"; then
                   printf '%s\n' "$folder/$requested"
                   return
               fi ;;
        esac
        text_of stub.not_linked server "$requested" >&2
        return 1
    fi

    for candidate in "$folder"/*; do
        is_linked_server "$candidate" || continue
        count=$((count + 1))
        chosen=$candidate
    done
    case "$count" in
        0) text_of stub.no_link >&2; return 1 ;;
        1) printf '%s\n' "$chosen"; return ;;
    esac

    if ! ( : </dev/tty ) 2>/dev/null; then
        text_of stub.several_journals >&2
        return 1
    fi
    chosen=$(show_servers "$folder" "$client") || return 1
    is_linked_server "$folder/$chosen" || return 1
    printf '%s\n' "$folder/$chosen"
}

# The client's screen of the linked journals, one row each; prints the name chosen, and nothing on Esc.
show_servers() {
    local folder=$1 client=$2 work names status=0
    work=$(mktemp -d) || return 1
    names=$(linked_names "$folder")
    printf '%s\n' "$names" |
        jq -R -s '[split("\n")[] | select(. != "") | {key: ., label: ., line: null, onSelect: {type: "choose_server", values: {server: .}}}]' \
            > "$work/items.json" &&
        jq --slurpfile items "$work/items.json" '(.sections[] | select(.key == "servers") | .items) = $items[0]' \
            "$client/offline/choose-server.json" > "$work/screen.json" &&
        jq -n --arg project "$(basename "${folder%/.journal}")" '{project: $project}' > "$work/values.json" || status=1
    if [ "$status" -eq 0 ]; then
        show_screen "$client" "$work" || status=1
    fi
    rm -rf -- "$work"
    return "$status"
}

# The screen in the folder, drawn by the client's menu library.
show_screen() {
    local JOURNAL_BUNDLE=$1
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/menu.sh"
    screen_act "$2/screen.json" "$2/values.json"
}

# A journal chosen on the list: its name is printed, and the list ends.
action_choose_server() {
    action_value "$1" server
}

linked_names() {
    local candidate
    for candidate in "$1"/*; do
        is_linked_server "$candidate" && printf '%s\n' "${candidate##*/}"
    done
    return 0
}

main "$@"
