#!/bin/sh
# Ends kept drivers in an agent's container, each with its process group, and ends with 1 when a program still runs.
#   sh -c "<this script>" journal-provider-end one <folder of the driver>
#   sh -c "<this script>" journal-provider-end all <folder that holds the drivers, ending in a slash>
set -eu

# How often the group is looked for after each signal, a tenth of a second apart.
LOOKS=20

main() {
    local group wanted status=0 newline='
'
    # What stands in the command line of journal-provider-keep for the drivers meant, one argument to a line.
    case "$1" in
        one) wanted="$newline$2$newline" ;;
        all) wanted="$newline$2" ;;
    esac
    for group in $(print_kept_groups "$wanted"); do
        end_group TERM "$group" || end_group KILL "$group" || status=1
    done
    return "$status"
}

# The group of each driver journal-provider-keep holds open here: its child that leads a session of its own. A number in
# a folder alone says nothing, as after a new container it may belong to another program.
print_kept_groups() {
    local file keeper
    for file in $(grep -lzE '(^|/)journal-provider-keep$' /proc/[0-9]*/cmdline 2> /dev/null); do
        case "$(tr '\000' '\n' < "$file" 2> /dev/null)" in
            *"$1"*) ;;
            *) continue ;;
        esac
        keeper=${file%/cmdline}
        keeper=${keeper#/proc/}
        sed -n "s/^\([0-9]*\) (.*) . $keeper \1 \1 .*/\1/p" /proc/[0-9]*/stat 2> /dev/null || :
    done
}

# Signals the group and gives 0 once none of its programs runs.
end_group() {
    local looks=0
    kill -s "$1" -- "-$2" 2> /dev/null || :
    while is_running "$2"; do
        [ "$looks" -lt "$LOOKS" ] || return 1
        looks=$((looks + 1))
        sleep 0.1
    done
}

# Whether a program of the group still runs. One that ended and that no parent has collected counts as gone.
is_running() {
    sed -n 's/^[0-9]* (.*) [^ZX] [0-9]* \([0-9]*\) .*/\1/p' /proc/[0-9]*/stat 2> /dev/null | grep -qx "$1"
}

main "$@"
