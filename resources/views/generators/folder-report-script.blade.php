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
project_journal=
server_name=
server_folder=
staged_key=
launcher_path=
linked_path=


{!! $terminalLink !!}

cleanup() {
    if [ -n "$spinner" ]; then
        stop_terminal_spinner "$spinner"
        spinner=
    fi
    if [ -n "$staged_key" ]; then
        rm -f -- "$staged_key"
        staged_key=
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
    report_failure='This folder cannot be read. Run the link command from inside the project folder.'
    path=$(pwd -P && printf .) || return 1
    path=${path%.}
    path=${path%?}
    set --
    if [ -n "$m" ]; then
        project_journal="$path/.journal"
        report_failure="The journal's address $origin is not one this script can link to."
        server_name=$(server_name_of "$origin") || return 1
        server_folder="$project_journal/$server_name"
        launcher_path=$(find_launcher_path) || {
            report_failure="Another journal command comes first on your PATH, or none of ~/.local/bin, /opt/homebrew/bin and /usr/local/bin can be written. Remove the other journal command and run the link command again."
            return 1
        }
        report_failure="The folder's link key could not be prepared in $project_journal. Check that this folder is writable and that its .journal folder is not tracked by Git."
        staged_key=$(stage_folder_key "$path" "$server_folder") || return 1
        linked_path=$path
        # curl reads the key from its file, so no process listing shows it.
        set -- --data-urlencode "folder_key@$staged_key"
    fi

    report_folder_to_server "$@"
}

# The server's answer names why it refused, such as an expired or used link command.
report_folder_to_server() {
    local answer status
    answer=$(request --max-time 20 --request POST --header 'Accept: application/json' --write-out '\n%{http_code}' \
        --data-urlencode "path=$path" --data-urlencode "machine=$m" "$@" "$report_address") || {
        report_failure="The journal at $origin could not be reached. Check that it is running and run the link command again."
        return 1
    }
    status=${answer##*
}
    case "$status" in
        2??) return 0 ;;
        401|403|404|410) report_failure='This link command has expired or was already used. Copy a new one from the Projects page and run it here again.' ;;
        422) report_failure="The journal refused this folder: $(printf '%s' "${answer%
*}" | refusal_message_of)" ;;
        *) report_failure="The journal answered $status. Copy a new link command from the Projects page and run it here again." ;;
    esac
    return 1
}

refusal_message_of() {
    sed -n 's/.*"message":"\([^"]*\)".*/\1/p' | head -n 1
}

# The link and both launchers are published only after the owner confirms.
settle_folder_key() {
    [ -n "$linked_path" ] && [ "$1" = confirmed ] || return 0
    local home_link
    home_link=$(home_link_of "$origin" "$linked_path")
    write_server_link "$origin" "$server_folder" "$staged_key" "$home_link" || return 1
    install_launchers || return 1
    migrate_other_servers "$linked_path"
}

install_launchers() (
    local script="$project_journal/journal" staged
    [ ! -L "$script" ] || return 1
    if [ -e "$script" ] && ! grep -q '^# Journal linked project script\.' "$script"; then
        return 1
    fi
    umask 077
    staged=$(mktemp "$script.XXXXXXXX") || return 1
    trap 'rm -f -- "$staged"' EXIT
    cat > "$staged" <<'JOURNAL_PROJECT_SCRIPT'
{!! $stub !!}
JOURNAL_PROJECT_SCRIPT
    chmod 0700 "$staged" && mv -f "$staged" "$script" || return 1

    if is_project_launcher "$launcher_path" || runs_project_scripts "$launcher_path"; then
        return 0
    fi
    staged=$(mktemp "$launcher_path.XXXXXXXX") || return 1
    cat > "$staged" <<'JOURNAL_PROJECT_LAUNCHER'
{!! $launcher !!}
JOURNAL_PROJECT_LAUNCHER
    chmod 0755 "$staged" || return 1
    ln "$staged" "$launcher_path" 2>/dev/null || is_project_launcher "$launcher_path"
)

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
            if [ -n "$linked_path" ]; then
                draw_terminal_card success 'Folder linked' 'Run journal in this folder to start a chat.'
            else
                draw_terminal_card success 'Folder confirmed' 'You can follow the connection on the Projects page.'
            fi
            ;;
        refused)
            draw_terminal_card error 'Folder not connected' 'The confirmation was cancelled on the Projects page.'
            return 1
            ;;
        expired)
            draw_terminal_card error 'Confirmation expired' \
                'Copy a new link command from the Projects page and run it here again.' "$projects_address"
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

    report_failure='Copy a new link command from the Projects page and run it here again.'
    if ! report_folder; then
        draw_terminal_card error 'Could not link this folder' "$report_failure" "$projects_address"
        return 1
    fi

    draw_terminal_card info 'Folder reported' \
        'Confirm this folder on the Projects page to connect it.' "$projects_address"
    if is_terminal; then
        spin_terminal 'Waiting for confirmation' &
        spinner=$!
    fi

    decision=$(wait_for_decision) || decision=interrupted
    if ! settle_folder_key "$decision"; then
        draw_terminal_card error 'Folder link could not be saved' 'Check that this folder and the launcher location are writable.'
        return 1
    fi
    show_decision "$decision"
}

main
