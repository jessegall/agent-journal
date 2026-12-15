#!/bin/sh
# Journal linked project script. Selects a server in .journal and runs the journal's client installed on this machine.
set +x
set -u

main() {
    local project folder requested server origin key client
    project=$(cd -P "$(dirname "$0")/.." && pwd -P) || exit 1
    folder="$project/.journal"
    requested=
    if [ "${1:-}" = --server ]; then
        [ "$#" -ge 2 ] || { printf '%s\n' 'journal: --server needs a linked server name.' >&2; exit 2; }
        requested=$2
        shift 2
    fi
    server=$(choose_server "$folder" "$requested") || exit 1
    origin=$(cat "$server/origin") || exit 1
    key=$(cat "$server/key") || exit 1
    case "$origin" in http://*|https://*) ;; *) exit 1 ;; esac
    case "$key" in *[!0-9a-f]*) exit 1 ;; esac
    [ "${#key}" -eq 64 ] || exit 1
    client=$(installed_client) || stop_uninstalled
    PATH="${client%/*}/bin:$PATH" JOURNAL_PROJECT_ROOT=$project JOURNAL_SERVER_FOLDER=$server JOURNAL_BUNDLE=$client \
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
    printf '%s\n' "journal: the journal's files are not installed on this machine; run the folder's link line from the project page again." >&2
    exit 1
}

is_linked_server() {
    [ -d "$1" ] && [ ! -L "$1" ] && [ -f "$1/origin" ] && [ ! -L "$1/origin" ] &&
        [ -f "$1/key" ] && [ ! -L "$1/key" ]
}

choose_server() {
    local folder=$1 requested=$2 candidate answer count=0 chosen=
    if [ -n "$requested" ]; then
        case "$requested" in
            .*|*/*) ;;
            *) if is_linked_server "$folder/$requested"; then
                   printf '%s\n' "$folder/$requested"
                   return
               fi ;;
        esac
        printf 'journal: %s is not a server linked to this project.\n' "$requested" >&2
        return 1
    fi

    for candidate in "$folder"/*; do
        is_linked_server "$candidate" || continue
        count=$((count + 1))
        chosen=$candidate
    done
    case "$count" in
        0) printf '%s\n' 'journal: this project has no confirmed server link.' >&2; return 1 ;;
        1) printf '%s\n' "$chosen"; return ;;
    esac

    printf '%s\n' 'Choose a journal server:' >&2
    count=0
    for candidate in "$folder"/*; do
        is_linked_server "$candidate" || continue
        count=$((count + 1))
        printf '  %s. %s\n' "$count" "${candidate##*/}" >&2
    done
    if ! ( : </dev/tty ) 2>/dev/null; then
        printf '%s\n' 'journal: pass --server followed by a server name.' >&2
        return 1
    fi
    printf '%s' 'Server number: ' >&2
    IFS= read -r answer </dev/tty || return 1
    count=0
    for candidate in "$folder"/*; do
        is_linked_server "$candidate" || continue
        count=$((count + 1))
        if [ "$count" = "$answer" ]; then
            printf '%s\n' "$candidate"
            return
        fi
    done
    printf '%s\n' 'journal: choose a server number from the list.' >&2
    return 1
}

main "$@"
