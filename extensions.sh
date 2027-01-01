#!/bin/sh
# Turns the extensions of this journal off and on, or takes one out, from outside: for when no page opens any more.
#   ./extensions.sh                    what is installed, and what is off
#   ./extensions.sh off [name]         the journal starts without it, or without any
#   ./extensions.sh on [name]
#   ./extensions.sh remove <name>      builds the journal without it; its data stays
set -eu

main() {
    cd "$(dirname "$0")"
    load_libraries
    { [ -f .env ] && [ -f compose.yaml ]; } || stop_with extensions.no_installation
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal-extensions.XXXXXX")
    trap 'rm -rf "$work"' EXIT
    PATH=$(add_tools "$(provide_jq "$work")")
    case ${1:-list} in
        list) [ $# -le 1 ] || show_usage; list_extensions ;;
        off) [ $# -le 2 ] || show_usage; turn_off "${2:-}" ;;
        on) [ $# -le 2 ] || show_usage; turn_on "${2:-}" ;;
        remove) [ $# -eq 2 ] || show_usage; remove_one "$2" ;;
        *) show_usage ;;
    esac
}

load_libraries() {
    local library
    for library in settings lock jq extension-files; do
        # shellcheck disable=SC1090
        . "scripts/lib/$library.sh"
    done
    # shellcheck disable=SC1091
    . resources/terminal/lib/texts.sh
}

# Puts the folder of a fetched tool first in the path; the path as it is without one.
add_tools() {
    printf '%s\n' "${1:+$1:}$PATH"
}

show_usage() {
    print_text extensions.usage >&2
    exit 64
}

stop_with() {
    print_text "$@" >&2
    exit 1
}

# The packages extensions/installed.json names, one a line; none without the file.
list_packages() {
    [ -f extensions/installed.json ] || return 0
    HOME=/dev/null jq -r '.extensions[].package' extensions/installed.json
}

# A name is a package that is installed; anything else ends here, before it is used.
check_name() {
    { is_package_name "$1" && is_installed_extension "$1"; } || stop_with extensions.unknown
}

is_switched_off() {
    local off
    off=$(read_setting JOURNAL_EXTENSIONS_OFF)
    [ "$off" = all ] || case ",$off," in *",$1,"*) ;; *) return 1 ;; esac
}

list_extensions() {
    local package found=
    for package in $(list_packages); do
        found=yes
        is_package_name "$package" || continue
        if is_switched_off "$package"; then
            print_text extensions.is_off name "$package"
        else
            print_text extensions.is_on name "$package"
        fi
    done
    [ -n "$found" ] || print_text extensions.none
}

turn_off() {
    local off
    off=$(read_setting JOURNAL_EXTENSIONS_OFF)
    if [ -z "$1" ]; then
        off=all
    else
        check_name "$1"
        is_switched_off "$1" || off=${off:+$off,}$1
    fi
    restart_with "$off"
    print_text extensions.switched_off
    print_text extensions.not_undone
}

turn_on() {
    local off name kept=
    off=$(read_setting JOURNAL_EXTENSIONS_OFF)
    if [ -n "$1" ]; then
        check_name "$1"
        [ "$off" != all ] || off=$(list_packages | tr '\n' ',')
        # The names are packages, which hold no spaces.
        # shellcheck disable=SC2046
        for name in $(printf '%s' "$off" | tr ',' ' '); do
            [ "$name" = "$1" ] || kept=${kept:+$kept,}$name
        done
    fi
    restart_with "$kept"
    print_text extensions.switched_on
}

# Writes the setting and starts the services anew with it, while no update runs.
restart_with() {
    # The lock takes over what happens at the end, so the fetched tools go first.
    rm -rf "$work"
    mkdir -p .update
    acquire_lock .update/lock || stop_with extensions.busy
    drop_lock_at_exit .update/lock
    set_setting JOURNAL_EXTENSIONS_OFF "$1"
    docker compose up -d || stop_with extensions.not_started
}

remove_one() {
    check_name "$1"
    print_text extensions.not_undone
    rm -rf "$work"
    JOURNAL_EXTENSION_CHANGE="remove $1" exec sh ./update.sh
}

main "$@"
