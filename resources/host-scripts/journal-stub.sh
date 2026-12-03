#!/bin/sh
# The only program a linked folder's line installs: in a linked folder it runs the launcher its journal serves now,
# downloaded once per digest and checked; anywhere else it runs the journal command that was there before.
set -u

main() {
    local link origin key digest bundle
    link=$(find_link "$PWD") || run_previous_journal "$@"
    origin=$(cat "${link%/folders/*}/origin")
    key=$(cat "$link/key")
    digest=$(read_served_digest "$origin" "$key") || stop_unreached "$origin"
    bundle="$HOME/.agent-journal/bundles/$digest"
    [ -f "$bundle/launcher.sh" ] || install_bundle "$origin" "$key" "$digest" || exit 1
    JOURNAL_ORIGIN_FOLDER=${link%/folders/*} JOURNAL_LINK_FOLDER=$link JOURNAL_BUNDLE=$bundle exec sh "$bundle/launcher.sh" "$@"
}

sha256_of() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
}

# The link of this folder or the nearest folder above it, whichever journal linked it.
find_link() {
    local folder digest link
    folder=$1
    while :; do
        digest=$(printf '%s' "$folder" | sha256_of)
        for link in "$HOME"/.agent-journal/journals/*/folders/"$digest"; do
            [ -f "$link/key" ] && printf '%s\n' "$link" && return 0
        done
        [ "$folder" != / ] || return 1
        folder=$(dirname "$folder")
    done
}

# The first journal on the PATH that is not this stub, as if the stub were never installed.
run_previous_journal() {
    local entry
    for entry in $(printf '%s' "$PATH" | tr ':' ' '); do
        [ "$entry" != "$HOME/.agent-journal/stub" ] || continue
        [ ! -x "$entry/journal" ] || exec "$entry/journal" "$@"
    done
    printf 'journal: this folder is not linked to a journal; paste its line from the Projects page here.\n' >&2
    exit 1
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
install_bundle() {
    local bundles lock stage
    bundles="$HOME/.agent-journal/bundles"
    lock="$bundles/.lock.$3"
    stage=
    mkdir -p "$bundles" || return 1
    take_lock "$lock" || return 1
    trap 'rm -rf "$lock" ${stage:+"$stage"}' EXIT INT TERM HUP
    if [ ! -f "$bundles/$3/launcher.sh" ]; then
        stage=$(mktemp -d "$bundles/.$3.XXXXXX") || return 1
        download_bundle "$1" "$2" "$3" "$stage"
        mv "$stage" "$bundles/$3" || return 1
        stage=
    fi
    rm -rf "$lock"
    trap - EXIT INT TERM HUP
}

# A staged download is checked against its digest before it is published.
download_bundle() {
    fetch_with_key "$1/terminal/bundle/$3" "$2" --output "$4/bundle.tar" || stop_unreached "$1"
    [ "$(sha256_of < "$4/bundle.tar")" = "$3" ] || refuse_download
    tar -xf "$4/bundle.tar" -C "$4" && rm "$4/bundle.tar" && [ -f "$4/launcher.sh" ] || refuse_download
}

# A lock whose holder is gone is taken over.
take_lock() {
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
