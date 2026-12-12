#!/bin/sh
# Journal linked project script. Selects a server in .journal and checks its launcher bundle before running it.
set +x
set -u

main() {
    local project folder requested server origin key digest bundle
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
    digest=$(read_served_digest "$origin" "$key") || stop_unreached "$origin"
    bundle="$server/bundles/$digest"
    [ -f "$bundle/launcher.sh" ] || install_bundle "$server/bundles" "$origin" "$key" "$digest" || exit 1
    JOURNAL_PROJECT_ROOT=$project JOURNAL_SERVER_FOLDER=$server JOURNAL_BUNDLE=$bundle \
        exec sh "$bundle/launcher.sh" "$@"
}

sha256_of() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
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

# The key reaches curl on its standard input, so no process listing shows it; -q skips every .curlrc.
fetch_with_key() {
    local address key
    address=$1
    key=$2
    shift 2
    printf 'header = "Authorization: Bearer %s"\n' "$key" | curl -q --config - --silent --fail --max-time 20 "$@" "$address"
}

read_served_digest() {
    local reply digest
    reply=$(fetch_with_key "$1/terminal/bundle" "$2") || return 1
    digest=$(printf '%s' "$reply" | sed -n 's/.*"digest":"\([0-9a-f]\{64\}\)".*/\1/p')
    [ -n "$digest" ] || return 1
    printf '%s\n' "$digest"
}

stop_unreached() {
    printf 'journal: the journal at %s could not be reached; nothing was started.\n' "$1" >&2
    exit 1
}

# One installer per digest; the lock is let go before the launcher runs, as no trap runs on exec.
install_bundle() (
    local bundles=$1 origin=$2 key=$3 digest=$4 lock stage=
    lock="$bundles/.lock.$digest"
    umask 077
    mkdir -p "$bundles" || return 1
    acquire_lock "$lock" || return 1
    trap 'rm -rf -- "$lock" ${stage:+"$stage"}' EXIT
    trap 'exit 1' INT TERM HUP
    if [ ! -f "$bundles/$digest/launcher.sh" ]; then
        stage=$(mktemp -d "$bundles/.$digest.XXXXXX") || return 1
        download_bundle "$origin" "$key" "$digest" "$stage"
        mv "$stage" "$bundles/$digest" || return 1
        stage=
    fi
)

# A staged download is checked against its digest before it is published.
download_bundle() {
    fetch_with_key "$1/terminal/bundle/$3" "$2" --output "$4/bundle.tar" || stop_unreached "$1"
    [ "$(sha256_of < "$4/bundle.tar")" = "$3" ] || refuse_download
    tar -xf "$4/bundle.tar" -C "$4" && rm "$4/bundle.tar" && [ -f "$4/launcher.sh" ] || refuse_download
}

# A lock whose holder is gone is taken over.
acquire_lock() {
    local holder
    until mkdir "$1" 2> /dev/null; do
        holder=$(cat "$1/pid" 2> /dev/null)
        if [ -z "$holder" ] || ! kill -0 "$holder" 2> /dev/null; then
            rm -rf "$1"
            continue
        fi
        sleep 1
    done
    printf '%s\n' "$$" > "$1/pid"
}

refuse_download() {
    printf "journal: the journal's launcher did not match its digest; nothing was started. Run journal again.\n" >&2
    exit 1
}

main "$@"
