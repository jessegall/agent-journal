#!/bin/sh
# Ends what the commands of agents left running, on this machine and in containers. Only commands with a file in the
# folder of their chat are looked at, so a program the journal did not start is never touched.
#   end-commands.sh --check <folder of the chats>   of a chat that runs what ended commands left, of one that ended all
#   end-commands.sh --ended <chat folder>           all of this chat
#   end-commands.sh --left <chat folder>            what ended commands of this chat left
set -u

JOURNAL_BUNDLE=$(cd "$(dirname "$0")" && pwd)

. "$JOURNAL_BUNDLE/lib/end-programs.sh"
. "$JOURNAL_BUNDLE/lib/container-programs.sh"

main() {
    local folder files left=0
    if [ "$1" = --check ]; then
        claim_check "$2" || return 0
        files=$(ls -d "$2"/*/commands/* 2> /dev/null)
    else
        files=$(ls -d "$2"/commands/* 2> /dev/null)
    fi
    # What runs is read once for all chats. The files come first, so a command that starts meanwhile is not taken for
    # one that ended, and the marks come next, so what started a program is in the list as well.
    MARKS=$(list_marks)
    PROCESSES=$(list_processes)
    case "$1" in
        --ended) end_commands_of "$2" no "$files" ;;
        --left) end_commands_of "$2" yes "$files" ;;
        --check)
            for folder in "$2"/*/commands; do
                [ ! -d "$folder" ] || end_commands_of "${folder%/commands}" '' "$files" || left=1
            done
            rmdir "$2/.commands-check"
            return "$left"
            ;;
    esac
}

# One terminal looks for all of them, once a minute. A look that broke off long ago holds back no other.
claim_check() {
    local lock="$1/.commands-check" last="$1/.commands-checked"
    [ -z "$(find "$last" -prune -mmin -1 2> /dev/null)" ] || return 1
    [ -z "$(find "$lock" -prune -mmin +10 2> /dev/null)" ] || rmdir "$lock" 2> /dev/null
    mkdir "$lock" 2> /dev/null || return 1
    : > "$last"
}

# Gives 1 when something still runs, or when Docker did not say.
#   end_commands_of <chat folder> <whether the chat runs> <files of commands>
end_commands_of() {
    local folder="$1/commands" is_running="$2" marks="$MARKS" processes="$PROCESSES" names file id last='' left=0
    [ -d "$folder" ] || return 0
    # The chat may have started after the programs were read, while the commands of another chat ended.
    if [ -z "$is_running" ] && ! is_chat_running "$processes" "$1"; then
        marks=$(list_marks)
        processes=$(list_processes)
    fi
    # A list without this script itself is not whole, so it cannot tell that a command ended.
    [ -n "$(parent_of "$processes" "$$")" ] || return 1
    [ -n "$is_running" ] || ! is_chat_running "$processes" "$1" || is_running=yes
    names=$(print_names "$folder" "$3")
    set --
    for file in $names; do
        id=${file%%.*}
        # The records of a command stand right behind its own file.
        [ "$id" != "$last" ] || continue
        last=$id
        if [ "$is_running" = yes ] && is_command_running "$processes" "$id"; then
            continue
        fi
        if end_command "$folder" "$id" "$processes" "$marks"; then
            set -- "$@" "$folder/$id"
        else
            left=1
        fi
    done
    [ "$#" -eq 0 ] || rm -f -- "$@"
    [ "$is_running" = yes ] || rmdir "$folder" 2> /dev/null
    return "$left"
}

# The names of the files that stand in the folder: print_names <folder> <files>
print_names() {
    local file
    printf '%s\n' "$2" | while IFS= read -r file; do
        case "$file" in "$1"/*) printf '%s\n' "${file##*/}" ;; esac
    done
}

# Whether the journal command of the chat still runs, or the waiter beside its driver.
is_chat_running() {
    local pid
    pid=$(jq -r '.pid // empty' "$2/running.json" 2> /dev/null)
    [ -z "$pid" ] || ! printf '%s\n' "$1" | grep -q "^$pid .*launcher\.sh" || return 0
    pid=$(cat "$2/wake.lock/pid" 2> /dev/null)
    [ -n "$pid" ] && printf '%s\n' "$1" | grep -q "^$pid .*wait-for-work\.sh"
}

# Whether the program that waits for the command is there: the one before a part of a shell line, or the runner of a
# process.
is_command_running() {
    case "$1" in
        *"journal-command-executor $2 "* | *"journal-command-executor --"*" $2 "*) is_named_in "$1" "$2" && return 0 ;;
    esac
    case "$1" in
        *run-process.sh*" $2 "*) printf '%s\n' "$1" | grep -q "run-process\.sh .* $2 " && return 0 ;;
    esac
    return 1
}

# Ends all of a command: what still runs its line, what carries its mark, and what it left in containers.
#   end_command <folder of the commands> <command id> <processes> <marks>
end_command() {
    local process="${1%/commands}/processes/$2.log" pid
    if is_command_running "$3" "$2"; then
        # The runner of a process ends the rest by itself and reports it.
        if [ -f "$process.pid" ]; then
            : > "$process.stop"
            pid=$(cat "$process.pid")
            end_tree "$pid"
        fi
        end_part "$2" || return 1
    elif printf '%s\n' "$4" | grep -q " $2\$"; then
        end_leftovers "$2" || return 1
    fi
    end_in_containers "$1" "$2"
}

main "$@"
