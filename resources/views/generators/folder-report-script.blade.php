#!/bin/sh
set +x
set -u

code={!! $code !!}
origin={!! $origin !!}
report_address={!! $reportAddress !!}
status_address={!! $statusAddress !!}
projects_address={!! $projectsAddress !!}
confirmation_seconds={!! $confirmationSeconds !!}
terminal_library=
spinner=
link_folder=

cleanup() {
    if [ -n "$spinner" ]; then
        stop_terminal_spinner "$spinner"
        spinner=
    fi
    if [ -n "$terminal_library" ]; then
        rm -f "$terminal_library"
        terminal_library=
    fi
}

use_terminal_library() {
    terminal_library=$(mktemp "${TMPDIR:-/tmp}/journal-terminal.XXXXXXXX") || return 1
    cat > "$terminal_library" <<'JOURNAL_TERMINAL_UI'
{!! $terminalLibrary !!}
JOURNAL_TERMINAL_UI
    . "$terminal_library"
}

request() {
    printf 'Authorization: Bearer %s\n' "$code" | curl --disable --silent --header @- "$@"
}

report_folder() {
    m=''
    {!! $machineLine !!}
    path=$(pwd -P && printf .) || return 1
    path=${path%.}
    path=${path%?}
    set --
    if [ -n "$m" ]; then
        stage_folder_key "$path" || return 1
        # curl reads the key from its file, so no process listing shows it.
        set -- --data-urlencode "folder_key@$link_folder/.key.pending"
    fi

    request --fail --max-time 20 --request POST --header 'Accept: application/json' \
        --data-urlencode "path=$path" --data-urlencode "machine=$m" "$@" "$report_address" >/dev/null
}

sha256_of() {
    if command -v sha256sum >/dev/null 2>&1; then
        printf '%s' "$1" | sha256sum | cut -c1-64
    else
        printf '%s' "$1" | shasum -a 256 | cut -c1-64
    fi
}

# A folder on another machine gets a key made here, staged until the owner confirms; only its digest is kept there.
stage_folder_key() {
    journal_folder="$HOME/.agent-journal/journals/$(sha256_of "$origin")"
    link_folder="$journal_folder/folders/$(sha256_of "$1")"
    (umask 077 && mkdir -p "$link_folder" && printf '%s\n' "$origin" > "$journal_folder/origin") || return 1
    (umask 077 && od -An -N32 -tx1 /dev/urandom | tr -d ' \n' > "$link_folder/.key.pending") || return 1
    printf '{"path":"%s"}\n' "$(printf '%s' "$1" | sed 's/\\/\\\\/g; s/"/\\"/g')" > "$link_folder/folder.json"
}

# The confirmed folder keeps its key and gets the journal command; a refused or expired one drops its key.
settle_folder_key() {
    [ -n "$link_folder" ] || return 0
    if [ "$1" = confirmed ]; then
        mv "$link_folder/.key.pending" "$link_folder/key" && install_stub
    else
        rm -f "$link_folder/.key.pending"
    fi
}

# The stub is the journal command of a linked folder; each shell runs it through a block between markers.
install_stub() {
    mkdir -p "$HOME/.agent-journal/stub" || return 1
    cat > "$HOME/.agent-journal/stub/journal" <<'JOURNAL_STUB'
{!! $stub !!}
JOURNAL_STUB
    chmod 0755 "$HOME/.agent-journal/stub/journal"
    add_shell_block "${ZDOTDIR:-$HOME}/.zshrc"
    add_shell_block "$HOME/.bashrc"
    [ ! -d "${XDG_CONFIG_HOME:-$HOME/.config}/fish" ] || add_fish_function
}

add_shell_block() {
    ! grep -q '^# >>> agent journal >>>$' "$1" 2>/dev/null || return 0
    printf '%s\n' '# >>> agent journal >>>' \
        'journal() { "$HOME/.agent-journal/stub/journal" "$@"; }' \
        '# <<< agent journal <<<' >> "$1"
}

add_fish_function() {
    mkdir -p "${XDG_CONFIG_HOME:-$HOME/.config}/fish/conf.d"
    printf '%s\n' 'function journal; $HOME/.agent-journal/stub/journal $argv; end' \
        > "${XDG_CONFIG_HOME:-$HOME/.config}/fish/conf.d/agent-journal.fish"
}

wait_for_decision() {
    failures=0
    deadline=$(($(date +%s) + confirmation_seconds))

    while [ "$(date +%s)" -lt "$deadline" ]; do
        if status=$(request --fail --max-time 8 "$status_address"); then
            failures=0
            case "$status" in
                waiting) ;;
                confirmed|refused|expired) printf '%s\n' "$status"; return ;;
                *) return 1 ;;
            esac
        else
            failures=$((failures + 1))
            [ "$failures" -lt 3 ] || return 1
        fi
        sleep 2
    done
    printf 'expired\n'
}

show_decision() {
    case "$1" in
        confirmed)
            if [ -n "$link_folder" ]; then
                draw_terminal_card success 'Folder linked' 'Open a new terminal in this folder and run journal.'
            else
                draw_terminal_card success 'Folder confirmed' 'You can follow the connection on the Projects page.'
            fi
            ;;
        refused)
            draw_terminal_card error 'Folder not connected' 'The confirmation was cancelled on the Projects page.'
            return 1
            ;;
        expired)
            draw_terminal_card error 'Confirmation expired' 'Open Projects to get a new line.' "$projects_address"
            return 1
            ;;
        *)
            draw_terminal_card error 'Connection interrupted' \
                'Open Projects to see the current status.' "$projects_address"
            return 1
            ;;
    esac
}

main() {
    trap cleanup EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    use_terminal_library || return 1

    if ! report_folder; then
        draw_terminal_card error 'Could not report this folder' 'Open Projects to get a new line.' "$projects_address"
        return 1
    fi

    draw_terminal_card info 'Folder reported' \
        'Confirm this folder on the Projects page to connect it.' "$projects_address"
    if is_terminal; then
        spin_terminal 'Waiting for confirmation' &
        spinner=$!
    fi

    decision=$(wait_for_decision) || decision=interrupted
    cleanup
    settle_folder_key "$decision"
    show_decision "$decision"
}

main
