#!/bin/sh
# Prints files of the folder FOLDER as base64: the one at FILE, or each path of FILES, one a line, on a line of its own. It
# ends with 1 for a FILE it does not give, and prints an empty line for such a path of FILES: one that leads out of the
# folder, a link, what lies behind one, a file that is not there and one larger than MAX_BYTES.
set -eu

main() {
    cd "${FOLDER:?}" || return 1

    if [ -z "${FILES:-}" ]; then
        print_file "${FILE:?}"
        return
    fi

    printf '%s\n' "$FILES" | while IFS= read -r path; do
        printf '%s\n' "$(print_file "$path" | tr -d '\n')"
    done
}

print_file() {
    case "/$1/" in
        //* | */../* | */./*) return 1 ;;
    esac
    ! is_linked "$1" && [ -f "$1" ] || return 1
    [ "$(wc -c < "$1")" -le "${MAX_BYTES:-1048576}" ] || return 1
    base64 < "$1"
}

# Whether the path is a link or lies behind one, which may lead out of the folder.
is_linked() {
    local rest=$1 seen=''
    while :; do
        seen=$seen${rest%%/*}
        [ ! -L "$seen" ] || return 0
        case $rest in
            */*) rest=${rest#*/} seen=$seen/ ;;
            *) return 1 ;;
        esac
    done
}

main "$@"
