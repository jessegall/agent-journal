#!/bin/sh
set -eu

# Fetches the program of the journal, checks it and starts the first meeting. The code of the line is the argument of
# this script and stands nowhere in it.

fail() {
    printf '%s\n' "$1" >&2
    exit 1
}

# Prints the system of this machine and the digest its program has to have.
pick_system() {
    case "$(uname -s) $(uname -m)" in
        'Darwin arm64') printf 'mac-arm %s' @MAC_ARM@ ;;
        'Darwin x86_64') printf 'mac-intel %s' @MAC_INTEL@ ;;
        'Linux aarch64' | 'Linux arm64') printf 'linux-arm %s' @LINUX_ARM@ ;;
        'Linux x86_64') printf 'linux-intel %s' @LINUX_INTEL@ ;;
        *) return 1 ;;
    esac
}

fetch() {
    local url=$1 file=$2 pin=@PIN@
    set -- -o "$file" "$url"
    [ -z "$pin" ] || set -- --noproxy '*' --proto '=https' --insecure --pinnedpubkey "$pin" "$@"
    curl -q -fsS "$@"
}

# Puts the program in the file from the first address that answers, and prints that address.
download_program() {
    local system=$1 file=$2 address
    for address in @ADDRESSES@; do
        if fetch "$address/install/m/@NUMBER@/$system" "$file"; then
            printf '%s' "$address"
            return 0
        fi
    done
    return 1
}

has_digest() {
    printf '%s  %s\n' "$1" "$2" | { shasum -a 256 -c - > /dev/null 2>&1 || sha256sum -c - > /dev/null 2>&1; }
}

main() {
    local code="${1:-}" picked system digest work address folder pin=@PIN@

    rm -f -- "$0"
    [ -n "$code" ] || fail @NO_CODE@
    picked=$(pick_system) || fail @UNSUPPORTED@
    system=${picked% *}
    digest=${picked#* }

    umask 077
    work=$(mktemp -d)
    trap 'rm -rf -- "$work"' 0
    address=$(download_program "$system" "$work/program") || fail @UNREACHABLE@
    has_digest "$digest" "$work/program" || fail @CHANGED@

    folder="${XDG_CONFIG_HOME:-$HOME/.config}/journal/machine/program/@VERSION@"
    mkdir -p "$folder" "$HOME/.local/bin"
    chmod 700 "$work/program"
    mv -f "$work/program" "$folder/journal-machine"
    ln -sfn "$folder/journal-machine" "$HOME/.local/bin/journal-machine"
    rm -rf -- "$work"
    trap - 0

    set -- meet --address "wss://${address#https://}/connect" --journal-key @JOURNAL_KEY@ --order-key @ORDER_KEY@ \
        --meeting @NUMBER@
    [ -z "$pin" ] || set -- "$@" --pin "$pin"
    JOURNAL_MACHINE_CODE=$code exec "$folder/journal-machine" "$@"
}

main "$@"
