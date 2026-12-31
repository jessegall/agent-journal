#!/bin/sh
# Reads the headers of the journal's answers with the shell alone, as the waiter reads several of them each time.

# The character each header of an answer ends on.
RETURN=$(printf '\r')

# Keeps in HEADER the value of a header of an answer, or nothing without it, read by the shell alone. The name is a
# pattern, as the journal names its headers with a capital or without: find_header <headers> <pattern of the name>
find_header() {
    local name value
    HEADER=
    while IFS=' ' read -r name value; do
        # shellcheck disable=SC2254
        case "$name" in
            $2) HEADER=${value%"$RETURN"} && return 0 ;;
        esac
    done 2> /dev/null < "$1"
}

# Keeps in SIGNAL_OFFER the signal the answer offers, an opaque file name and a numeric revision, or nothing:
#   find_signal_offer <headers>
find_signal_offer() {
    local key revision
    SIGNAL_OFFER=''
    find_header "$1" '[Jj]ournal-[Ww]ork-[Ss]ignal:'
    case "$HEADER" in *:*) ;; *) return 0 ;; esac
    key=${HEADER%:*}
    revision=${HEADER#*:}
    [ "${#key}" -eq 64 ] || return 0
    case "$key" in *[!0-9a-f]*) return 0 ;; esac
    case "$revision" in ''|*[!0-9]*) return 0 ;; esac
    SIGNAL_OFFER=$HEADER
}
