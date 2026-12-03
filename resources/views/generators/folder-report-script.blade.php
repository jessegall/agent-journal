#!/bin/sh
set +x
set -u

code={!! $code !!}
report_address={!! $reportAddress !!}
status_address={!! $statusAddress !!}
projects_address={!! $projectsAddress !!}
confirmation_seconds={!! $confirmationSeconds !!}
terminal_library=
spinner=

cleanup() {
    if [ -n "$spinner" ]; then
        journal_terminal_stop_spin "$spinner"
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

    request --fail --max-time 20 --request POST --header 'Accept: application/json' \
        --data-urlencode "path=$path" --data-urlencode "machine=$m" "$report_address" >/dev/null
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
            journal_terminal_card success 'Folder confirmed' 'You can follow the connection on the Projects page.'
            ;;
        refused)
            journal_terminal_card error 'Folder not connected' 'The confirmation was cancelled on the Projects page.'
            return 1
            ;;
        expired)
            journal_terminal_card error 'Confirmation expired' 'Open Projects to get a new line.' "$projects_address"
            return 1
            ;;
        *)
            journal_terminal_card error 'Connection interrupted' \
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
        journal_terminal_card error 'Could not report this folder' 'Open Projects to get a new line.' "$projects_address"
        return 1
    fi

    journal_terminal_card info 'Folder reported' \
        'Confirm this folder on the Projects page to connect it.' "$projects_address"
    if journal_terminal_is_tty; then
        journal_terminal_spin 'Waiting for confirmation' &
        spinner=$!
    fi

    decision=$(wait_for_decision) || decision=interrupted
    cleanup
    show_decision "$decision"
}

main
