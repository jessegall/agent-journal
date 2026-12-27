#!/bin/sh
set -eu

@LIBRARY@
confirm_connection() {
    local answer
    printf '\n%s\n\n' @TITLE@
    printf '%s: ' @NAME@
    IFS= read -r machine_name < /dev/tty
    printf '\n%s\n%s ' @CONSENT@ @QUESTION@
    IFS= read -r answer < /dev/tty
    case "$answer" in
        y|Y|yes|Yes) return 0 ;;
        *) return 1 ;;
    esac
}

connect_machine() {
    local address=$1 line=$2 name=$3 key=$4 pin=$5
    local digest body
    printf '%s' "$key" > "$connection_lock/key"
    digest=$(sha256_of "$connection_lock/key")
    rm -f "$connection_lock/key"
    body=$(jq -nc --arg code "$line" --arg name "$name" --arg keyDigest "$digest" \
        '{code: $code, name: $name, keyDigest: $keyDigest, accepted: true}')
    set -- --header 'Content-Type: application/json' --header 'Accept: application/json' "$address/machines/connect"
    if [ -n "$pin" ]; then
        set -- --noproxy '*' --proto '=https' --insecure --pinnedpubkey "$pin" "$@"
    fi
    printf '%s' "$body" | curl -q -fsS --max-time 30 --data-binary @- "$@"
}

install_machine_window() {
    local folder=$1 items=$2 entry
    printf '%s' "$items" | jq -r 'keys[]' | while IFS= read -r entry; do
        case "$entry" in /* | *..* | *[!a-zA-Z0-9._/-]*) return 1 ;; esac
        mkdir -p "$folder/menu/$(dirname "$entry")" || return 1
        printf '%s' "$items" | jq -erj --arg entry "$entry" '.[$entry]' > "$folder/menu/$entry" || return 1
    done
}

install_machine_command() {
    local bin="$HOME/.local/bin"
    command -v journal > /dev/null 2>&1 && return 0
    [ ! -e "$bin/journal" ] || return 0
    mkdir -p "$bin" || return 1
    (set -C; printf '%s\n' @COMMAND@ > "$bin/journal") || return 1
    chmod 755 "$bin/journal"
    command -v journal > /dev/null 2>&1 || printf '%s\n' @COMMAND_PATH@
}

# Prints the first of the addresses that reaches the journal from this machine.
reachable_address() {
    local line=$1 pin=$2 address
    shift 2
    for address in "$@"; do
        if fetch_quietly "$address/install/$line" "$pin"; then
            printf '%s' "$address"
            return 0
        fi
    done
    return 1
}

# Lets this user's browser trust the page of the journal. The certificate is good for the name of the journal alone, so it
# vouches for no other site. A user who gives no password goes on, and the browser asks once.
trust_journal_page() {
    local folder=$1 certificate=${2:-} keychain="$HOME/Library/Keychains/login.keychain-db"
    [ -n "$certificate" ] && [ "$(uname -s)" = Darwin ] && [ -f "$keychain" ] || return 0
    printf '%s\n' "$certificate" > "$folder/page.pem"
    printf '\n%s\n' @TRUST@
    if ! security add-trusted-cert -r trustRoot -p ssl -k "$keychain" "$folder/page.pem" < /dev/null > /dev/null 2>&1; then
        printf '%s\n' @TRUST_LATER@
    fi
}

fetch_quietly() {
    local url=$1 pin=$2
    set -- --connect-timeout 4 --max-time 30 --output /dev/null "$url"
    [ -z "$pin" ] || set -- --noproxy '*' --proto '=https' --insecure --pinnedpubkey "$pin" "$@"
    curl -q -fsS "$@" 2> /dev/null
}

main() {
    local line=@CODE@ pin=@PIN@
    local folder="${XDG_CONFIG_HOME:-$HOME/.config}/journal/connect"
    local address key reply id machine_name
    umask 077

    mkdir -p "$folder"
    PATH="$folder/bin:$PATH"
    export PATH
    provide_jq "$folder" > /dev/null
    if ! command -v jq > /dev/null 2>&1; then
        printf '%s\n' @REQUIRED@ >&2
        return 1
    fi

    if ! address=$(reachable_address "$line" "$pin" @ADDRESSES@); then
        printf '%s\n' @UNREACHABLE@ >&2
        return 1
    fi

    confirm_connection || return 1

    connection_lock=$folder/connecting

    if ! mkdir "$connection_lock"; then
        printf '%s\n' @EXISTS@ >&2
        return 1
    fi

    trap 'rm -f "$connection_lock/machine.json" "$connection_lock/key"; rmdir "$connection_lock"' 0

    if [ -e "$folder/machine.json" ]; then
        printf '%s\n' @EXISTS@ >&2
        return 1
    fi

    key=$(random_hex 32)
    reply=$(connect_machine "$address" "$line" "$machine_name" "$key" "$pin")
    id=$(printf '%s' "$reply" | jq -er '.id')
    printf '%s' "$key" | jq -Rs --arg id "$id" --arg address "$address" --arg name "$machine_name" --arg pin "$pin" \
        '{id: $id, address: $address, name: $name, key: ., pin: $pin}' > "$connection_lock/machine.json"
    printf '%s\n' @WORKER@ > "$folder/connect-worker.sh"
    printf '%s\n' @WINDOW@ > "$folder/connect-window.sh"
    install_machine_window "$folder" @WINDOW_FILES@
    mv "$connection_lock/machine.json" "$folder/machine.json"
    install_machine_command || :
    trust_journal_page "$folder" @PAGE_CERTIFICATE@
    printf '\n%s\n' @CONNECTED@

    # The line gives this script to the shell on its input, so the window reads the keys from the terminal itself.
    sh "$folder/connect-window.sh" "$folder/machine.json" < /dev/tty
}

main "$@"
