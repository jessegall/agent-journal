#!/bin/sh
# Prints the file at FILE in the folder FOLDER as base64. It ends with 1 for a path that leads out of the folder, a link,
# what lies behind one, a file that is not there and one larger than MAX_BYTES.
set -eu

main() {
    local file=${FILE:?}
    cd "${FOLDER:?}" || return 1
    case "/$file/" in
        //* | */../* | */./*) return 1 ;;
    esac
    ! is_linked "$file" && [ -f "$file" ] || return 1
    [ "$(wc -c < "$file")" -le "${MAX_BYTES:-1048576}" ] || return 1
    base64 < "$file"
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
