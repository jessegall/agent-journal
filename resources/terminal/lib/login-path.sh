#!/bin/sh

# Prints the journal's folders, the user's folders and the system defaults in search order.
print_terminal_path() {
    local folders="$1:${2:-}:${PATH:-}:$HOME/.local/bin:$HOME/.claude/local:$HOME/.bun/bin"
    folders="$folders:$HOME/.npm-global/bin:/opt/homebrew/bin:/usr/local/bin:/usr/bin:/bin"
    print_absolute_path "$folders" ':/usr/sbin:/sbin'
}

# Keeps distinct absolute folders in order, leaving the administrative folders for the end of PATH.
print_absolute_path() {
    local remaining="$1:" path='' folder
    while [ -n "$remaining" ]; do
        folder=${remaining%%:*}
        remaining=${remaining#*:}
        case "$folder" in
            /usr/sbin | /sbin) continue ;;
            /*) ;;
            *) continue ;;
        esac
        case ":$path:" in
            *":$folder:"*) ;;
            *) path="${path:+$path:}$folder" ;;
        esac
    done
    printf '%s%s\n' "$path" "${2:-}"
}

# Prints the private PATH saved by this service, trying its login shell only once even if the shell fails.
read_login_path() (
    local cache=$1 path='' output
    umask 077
    if [ ! -f "$cache" ]; then
        output=$(mktemp "$cache.XXXXXX") || return 1
        path=$(probe_login_path "$output" 2> /dev/null) || path=''
        printf '%s\n' "$path" > "$output" && mv -f "$output" "$cache" || rm -f -- "$output"
    fi
    IFS= read -r path < "$cache" && printf '%s\n' "$path"
)

# Takes only the framed PATH from the interactive login shell, with no terminal and a three-second deadline.
probe_login_path() (
    local output=$1 shell=${SHELL:-} probe timer status=0 first path last options=-lic startup=''
    case "$shell" in /*) [ -x "$shell" ] || return 1 ;; *) return 1 ;; esac
    case "${shell##*/}" in
        dash) options=-ic; startup='[ ! -r "$HOME/.profile" ] || . "$HOME/.profile"; ' ;;
    esac
    set -- "$shell" "$options" "$startup"'printf "%s\n" journal-path-start "$PATH" journal-path-end >&3'
    if command -v setsid > /dev/null 2>&1; then
        set -- setsid "$@"
    else
        set -m
    fi
    "$@" < /dev/null > /dev/null 3> "$output" &
    probe=$!
    end_login_probe "$probe" > /dev/null &
    timer=$!
    wait "$probe" || status=$?
    kill "$timer" 2> /dev/null || :
    wait "$timer" 2> /dev/null || :
    [ "$status" -eq 0 ] || return 1
    {
        IFS= read -r first && IFS= read -r path && IFS= read -r last &&
            [ "$first" = journal-path-start ] && [ "$last" = journal-path-end ]
    } < "$output" || return 1
    print_absolute_path "$path"
)

# Ends the probe's process group if the shell's startup files keep it waiting.
end_login_probe() {
    local probe=$1 timer
    sleep 3 &
    timer=$!
    trap 'kill "$timer" 2> /dev/null || :; exit 0' TERM
    wait "$timer"
    kill -KILL "-$probe" 2> /dev/null || kill -KILL "$probe" 2> /dev/null || :
}
