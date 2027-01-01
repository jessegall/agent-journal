#!/bin/sh
set -eu

@LIBRARY@
# Draws the screens of the journal, whose files came along with the line. The line gives this script to the shell on its
# input, so the keys come from the terminal itself.
open_screens() {
    . "$JOURNAL_BUNDLE/lib/menu.sh"
    . "$JOURNAL_BUNDLE/lib/machine-process.sh"
    (has_menu_terminal < /dev/tty 2> /dev/tty) 2> /dev/null || return 1
    keep_work_folder
    hold_menu
}

# Asks for the name of the machine, filled in with the one it has on its network, until there is one. The answer
# stays in a file: a value printed to a substitution would wait for the spinner of the screen, which goes on after it.
ask_name() {
    local values=$1 name
    name=$(uname -n | cut -d . -f 1)
    while :; do
        HOME=/dev/null jq -nc --arg name "$name" '{name: $name}' > "$values"
        run_screen_alone "$JOURNAL_BUNDLE/offline/machine-connect.json" "$values" > /dev/null || return 1
        name=$(HOME=/dev/null jq -r '.name // ""' "$values.typed")
        [ -z "$name" ] || return 0
    done
}

# Shows a screen with what is going on and one way on; it fails when the user refuses, which reads Cancel unless the
# caller names it.
ask_to_go_on() {
    local refuse=${4:-}
    [ -n "$refuse" ] || refuse=@CANCEL@
    HOME=/dev/null jq -nc --arg title "$1" --arg name "$machine_name" --arg consequence "$2" --arg accept "$3" --arg refuse "$refuse" \
        '{title: $title, name: $name, consequence: $consequence, accept: $accept, refuse: $refuse}' > "$TMPDIR/question.json"
    run_screen_alone "$JOURNAL_BUNDLE/offline/machine-confirmation.json" "$TMPDIR/question.json" > /dev/null
}

# Runs the step until it works, with what is in its way and Try again on a screen after each miss.
keep_trying() {
    local reason=$1
    shift
    until "$@"; do
        ask_to_go_on @FAILED@ "$reason" @RETRY@ || return 1
    done
}

connect_machine() {
    local address=$1 line=$2 name=$3 key=$4 pin=$5
    local digest body
    printf '%s' "$key" > "$connection_lock/key"
    digest=$(sha256_of "$connection_lock/key")
    rm -f "$connection_lock/key"
    body=$(HOME=/dev/null jq -nc --arg code "$line" --arg name "$name" --arg keyDigest "$digest" \
        '{code: $code, name: $name, keyDigest: $keyDigest, accepted: true}')
    set -- --header 'Content-Type: application/json' --header 'Accept: application/json' "$address/machines/connect"
    if [ -n "$pin" ]; then
        set -- --noproxy '*' --proto '=https' --insecure --pinnedpubkey "$pin" "$@"
    fi
    printf '%s' "$body" | curl -q -fs --max-time 30 --data-binary @- "$@"
}

install_machine_command() {
    local bin="$HOME/.local/bin"
    command -v journal > /dev/null 2>&1 && return 0
    mkdir -p "$bin" || return 1
    if [ ! -e "$bin/journal" ]; then
        (set -C; printf '%s\n' @COMMAND@ > "$bin/journal") || return 1
        chmod 755 "$bin/journal"
    fi
    open_command_folder
}

# Lets every new terminal of this user find the programs in ~/.local/bin, in the file their shell reads when it starts.
open_command_folder() {
    local line='export PATH="$HOME/.local/bin:$PATH"' profile
    case ":$PATH:" in *":$HOME/.local/bin:"*) return 0 ;; esac
    case "${SHELL##*/}" in
        zsh) profile="${ZDOTDIR:-$HOME}/.zshrc" ;;
        bash) profile="$HOME/.bashrc"; [ "$(uname -s)" != Darwin ] || profile="$HOME/.bash_profile" ;;
        fish)
            mkdir -p "$HOME/.config/fish/conf.d" || return 1
            profile="$HOME/.config/fish/conf.d/journal.fish"
            line='fish_add_path "$HOME/.local/bin"' ;;
        *) profile="$HOME/.profile" ;;
    esac
    ! grep -qsF "$line" "$profile" || return 0
    printf '\n%s\n' "$line" >> "$profile"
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
# vouches for no other site. It asks first; refused, it goes on and the browser shows its warning.
trust_journal_page() {
    local certificate=${1:-} keychain="$HOME/Library/Keychains/login.keychain-db"
    [ -n "$certificate" ] && [ "$(uname -s)" = Darwin ] && [ -f "$keychain" ] || return 0
    printf '%s\n' "$certificate" > "$folder/page.pem"
    ask_to_go_on @TRUST_TITLE@ @TRUST@ @TRUST_ACCEPT@ @TRUST_REFUSE@ || return 0
    security add-trusted-cert -r trustRoot -p ssl -k "$keychain" "$folder/page.pem" < /dev/null > /dev/null 2>&1 || :
}

fetch_quietly() {
    local url=$1 pin=$2
    set -- --connect-timeout 4 --max-time 30 --output /dev/null "$url"
    [ -z "$pin" ] || set -- --noproxy '*' --proto '=https' --insecure --pinnedpubkey "$pin" "$@"
    curl -q -fsS "$@" 2> /dev/null
}

# Brings jq where the machine lacks it. The screens are drawn with it, so this one question is plain text.
bring_jq() {
    while :; do
        provide_jq "$folder" > /dev/null
        ! command -v jq > /dev/null 2>&1 || return 0
        printf '%s ' @REQUIRED@
        IFS= read -r _ < /dev/tty || return 1
    done
}

# Asks before a new connection takes the place of the one this machine has.
agree_to_replace() {
    [ -e "$folder/machine.json" ] || return 0
    ask_to_go_on @EXISTS_TITLE@ @EXISTS@ @EXISTS_ACCEPT@
}

# Puts the new connection in place once the journal knows it, so a line that fails leaves the old one as it was.
keep_connection() {
    [ ! -e "$folder/machine.json" ] || signal_machine_process "$folder/worker/pid" TERM || :
    mv -f "$connection_lock/machine.json" "$folder/machine.json"
}

find_journal() {
    reachable_address "$line" "$pin" @ADDRESSES@ > "$connection_lock/address"
}

register_machine() {
    local reply
    reply=$(connect_machine "$address" "$line" "$machine_name" "$key" "$pin") || return 1
    printf '%s' "$reply" | HOME=/dev/null jq -er '.id' > "$connection_lock/id"
}

remove_connection_work() {
    rm -f "$connection_lock/machine.json" "$connection_lock/key" "$connection_lock/address" "$connection_lock/id"
    rmdir "$connection_lock" 2> /dev/null || :
    release_menu
    remove_work_folder
}

main() {
    local line=@CODE@ pin=@PIN@
    local folder="${XDG_CONFIG_HOME:-$HOME/.config}/journal/connect"
    local address id key machine_name is_command_new=no
    JOURNAL_BUNDLE="$folder/menu"
    umask 077

    mkdir -p "$folder"
    PATH="$folder/bin:$PATH"
    export PATH
    bring_jq || return 1
    printf '%s\n' @WORKER@ > "$folder/connect-worker.sh.next"
    mv -f "$folder/connect-worker.sh.next" "$folder/connect-worker.sh"
    sh "$folder/connect-worker.sh" "$folder/machine.json" --files < /dev/null

    if ! open_screens; then
        printf '%s\n' @TERMINAL@ >&2
        return 1
    fi

    connection_lock=$folder/connecting
    mkdir -p "$connection_lock"
    trap remove_connection_work 0

    ask_name "$TMPDIR/connect.json" || return 0
    machine_name=$(HOME=/dev/null jq -r '.name' "$TMPDIR/connect.json.typed")
    agree_to_replace || return 0
    keep_trying @UNREACHABLE@ find_journal || return 0
    address=$(cat "$connection_lock/address")
    key=$(random_hex 32)
    keep_trying @NOT_CONNECTED@ register_machine || return 0
    id=$(cat "$connection_lock/id")

    printf '%s' "$key" | HOME=/dev/null jq -Rs --arg id "$id" --arg address "$address" --arg name "$machine_name" --arg pin "$pin" \
        '{id: $id, address: $address, name: $name, key: ., pin: $pin}' > "$connection_lock/machine.json"
    keep_connection
    command -v journal > /dev/null 2>&1 || is_command_new=yes
    install_machine_command || :
    trust_journal_page @PAGE_CERTIFICATE@
    remove_connection_work
    trap - 0

    # The line gives this script to the shell on its input, so the window reads the keys from the terminal itself.
    sh "$folder/connect-window.sh" "$folder/machine.json" < /dev/tty || :
    [ "$is_command_new" = no ] || printf '%s\n' @COMMAND_PATH@
}

main "$@"
