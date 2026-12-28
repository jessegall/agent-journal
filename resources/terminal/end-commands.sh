#!/bin/sh
# Ends what the commands of agents left running, on this machine and in containers. Only commands with a file in the
# folder of their chat are looked at, so a program the journal did not start is never touched. The check also looks after
# the copies of the project that subagents leave, and after the folders of chats that are done.
#   end-commands.sh --check <folder of the chats> [<origin>]   of a chat that runs what ended commands left, of one that
#                                   ended all, and of any command and container of an agent that is over for the journal
#   end-commands.sh --ended <chat folder>                      all of this chat
#   end-commands.sh --left <chat folder>                       what ended commands of this chat left
set -u

JOURNAL_BUNDLE=$(cd "$(dirname "$0")" && pwd)
NEWLINE='
'
# The marks of started subagents and the context reports of sessions are removed once they are this old, in minutes.
SESSION_FILES_MINUTES=4320

. "$JOURNAL_BUNDLE/lib/end-programs.sh"
. "$JOURNAL_BUNDLE/lib/container-programs.sh"
. "$JOURNAL_BUNDLE/lib/copies-folder.sh"
. "$JOURNAL_BUNDLE/lib/sweep-containers.sh"
. "$JOURNAL_BUNDLE/lib/signed-request.sh"

main() {
    local folder files left=0
    if [ "$1" = --check ]; then
        claim_check "$2" || return 0
        load_sweepers
        files=$(ls -d "$2"/*/commands/* 2> /dev/null)
    else
        files=$(ls -d "$2"/commands/* 2> /dev/null)
    fi
    # What runs is read once for all chats. The files come first, so a command that starts meanwhile is not taken for
    # one that ended, and the marks come next, so what started a program is in the list as well.
    MARKS=$(list_marks)
    PROCESSES=$(list_processes)
    RUNNING=$(list_running "$PROCESSES")
    case "$1" in
        --ended) end_commands_of "$2" no "$files" ;;
        --left) end_commands_of "$2" yes "$files" ;;
        --check)
            if [ -n "${3:-}" ]; then
                sweep_commands "$2" "$3"
                sweep_containers "$2" "$3"
            fi
            for folder in "$2"/*/commands; do
                [ ! -d "$folder" ] || end_commands_of "${folder%/commands}" '' "$files" || left=1
            done
            # Last, as a copy with many files takes a while.
            if [ -n "${3:-}" ]; then
                sweep_copies "$3"
                # A list without this script itself is not whole, so it cannot tell that a chat ended.
                if [ -n "$(parent_of "$PROCESSES" "$$")" ] && claim_look_at_chats "$2"; then
                    release_left_sign_ins "$2"
                    sweep_chats "$2" "$3"
                    share_left_sessions "$2"
                    sweep_dated_copies "$2" "$3"
                    sweep_temporary_folders
                    send_folder_sizes "$2" "$3"
                fi
            fi
            sweep_session_files
            rmdir "$2/.commands-check"
            return "$left"
            ;;
    esac
}

# Removes the marks of started agents on this machine and the context reports of sessions that are old: an agent
# started that long ago is not started again, and a session that is back gets its report again.
sweep_session_files() {
    local started="${JOURNAL_SERVER_FOLDER:-}" context="${JOURNAL_CONTEXT_FOLDER:-${HOME:-}/.journal-context}"
    [ -n "$started" ] && find "$started/subagents-started" -mindepth 1 -maxdepth 1 -mmin "+$SESSION_FILES_MINUTES" \
        -exec rm -rf {} + 2> /dev/null || :
    [ -n "$context" ] && find "$context" -mindepth 1 -maxdepth 1 -name '*.json' -mmin "+$SESSION_FILES_MINUTES" \
        -exec rm -f {} + 2> /dev/null || :
}

# What only a user's machine has to look after; the image of an agent holds none of these files.
load_sweepers() {
    . "$JOURNAL_BUNDLE/lib/copy-state.sh"
    . "$JOURNAL_BUNDLE/lib/sweep-copies.sh"
    . "$JOURNAL_BUNDLE/lib/left-ends.sh"
    . "$JOURNAL_BUNDLE/lib/temporary-folder.sh"
    . "$JOURNAL_BUNDLE/lib/sweep-temporary.sh"
    . "$JOURNAL_BUNDLE/lib/sweep-chats.sh"
    . "$JOURNAL_BUNDLE/lib/share-sessions.sh"
}

# One terminal looks for all of them, once a minute. A look that broke off long ago holds back no other.
claim_check() {
    local lock="$1/.commands-check" last="$1/.commands-checked"
    [ -z "$(find "$last" -prune -mmin -1 2> /dev/null)" ] || return 1
    [ -z "$(find "$lock" -prune -mmin +10 2> /dev/null)" ] || rmdir "$lock" 2> /dev/null
    mkdir "$lock" 2> /dev/null || return 1
    : > "$last"
}

# Ends what still runs of commands that are over for the journal: their tool call, their process or their agent ended.
# One the journal does not know is left alone, as is every program without the id of a command.
#   sweep_commands <folder of the chats> <origin>
sweep_commands() {
    local ids id chat ended='' swept=''
    ids=$(list_ids)
    [ -n "$ids" ] || return 0
    for id in $(print_answer ended "$(request_journal "$2" "running=$(printf '%s' "$ids" | tr '\n' ',')")"); do
        # Only a command the journal was asked about can end.
        printf '%s\n' "$ids" | grep -Fqx -e "$id" || continue
        chat=$(chat_of "$1" "$id")
        if [ -n "$chat" ]; then
            end_command "$chat/commands" "$id" "$RUNNING" "$MARKS"
        else
            end_part "$id"
        fi
        ended="$ended $id"
    done
    [ -n "$ended" ] || return 0
    # A command counts as ended only once a new look finds nothing of it.
    MARKS=$(list_marks)
    PROCESSES=$(list_processes)
    RUNNING=$(list_running "$PROCESSES")
    ids=$(list_ids)
    for id in $ended; do
        printf '%s\n' "$ids" | grep -Fqx -e "$id" || swept="$swept,$id"
    done
    [ -z "$swept" ] || request_journal "$2" "swept=${swept#,}" > /dev/null
}

# The commands of which something runs, each once: by the marks, by the programs that wait for a part of a shell line,
# by the shells of lines with an id and by the runners of processes, whose chat folder ends with an id as well.
list_ids() {
    {
        printf '%s\n' "$MARKS" | cut -d ' ' -f 2
        printf '%s\n' "$PROCESSES" | LC_ALL=C sed -En "s#^[0-9]+ [0-9]+ $EXECUTOR#\\7#p"
        print_marked_lines "$PROCESSES" | cut -d ' ' -f 2
        print_process_ids "$PROCESSES"
    } | LC_ALL=C grep -Ex '[0-9A-Za-z]{26}' | sort -u
}

# Sends the fields to the journal and prints its answer: request_journal <origin> <fields>
request_journal() {
    send_signed "${JOURNAL_TOKEN:-}" --fail --max-time 20 --connect-timeout 5 --data "$2" \
        "$1/hooks/journal/terminal-commands" 2> /dev/null
}

# The commands, runs or copies under the name in the answer of the journal: print_answer <name> <answer>
print_answer() {
    printf '%s' "$2" | jq -r --arg name "$1" '.[$name] // [] | .[]' 2> /dev/null
}

# The folder of the chat that ran the command; nothing when it is none of these chats.
#   chat_of <folder of the chats> <command id>
chat_of() {
    local file
    for file in "$1"/*/commands/"$2" "$1"/*/processes/"$2".log.pid; do
        [ -f "$file" ] || continue
        file=${file%/*}
        printf '%s\n' "${file%/*}"
        return 0
    done
}

# Gives 1 when something still runs, or when Docker did not say.
#   end_commands_of <chat folder> <whether the chat runs> <files of commands>
end_commands_of() {
    local folder="$1/commands" is_running="$2" marks="$MARKS" processes="$PROCESSES" running="$RUNNING"
    local names file id last='' left=0
    [ -d "$folder" ] || return 0
    # The chat may have started after the programs were read, while the commands of another chat ended.
    if [ -z "$is_running" ] && ! is_chat_running "$processes" "$1"; then
        marks=$(list_marks)
        processes=$(list_processes)
        running=$(list_running "$processes")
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
        if [ "$is_running" = yes ] && is_command_running "$running" "$id"; then
            continue
        fi
        if end_command "$folder" "$id" "$running" "$marks"; then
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

# The commands for which the program that waits is there, each once with a space around it: every one a line names after
# the executor, as the shell of a line names the parts still to come, the shells of lines with an id and the runners of
# processes. A look at hundreds of commands reads the programs once: list_running <processes>
list_running() {
    printf ' %s ' "$({
        printf '%s\n' "$1" | LC_ALL=C grep -Eo 'journal-command-executor (--[a-z]+ )?[0-9A-Za-z]{26}( |$)' |
            LC_ALL=C sed -E 's/ $//; s/^.* //'
        print_marked_lines "$1" | cut -d ' ' -f 2
        print_process_ids "$1"
    } | sort -u | tr '\n' ' ')"
}

# The ids of the processes a runner of the journal waits for: print_process_ids <processes>
print_process_ids() {
    [ -n "$PROCESS_RUNNER_PATTERN" ] || return 0
    printf '%s\n' "$1" |
        LC_ALL=C sed -En "s#^.*$PROCESS_RUNNER_PATTERN .*/[0-9A-Za-z]{26} ([0-9A-Za-z]{26}) .*#\\1#p"
}

# Whether the command is among those that run: is_command_running <commands that run> <command id>
is_command_running() {
    case "$1" in *" $2 "*) return 0 ;; esac
    return 1
}

# Whether a program carries the mark of the command: is_marked <marks> <command id>
is_marked() {
    case "$1$NEWLINE" in *" $2$NEWLINE"*) return 0 ;; esac
    return 1
}

# Ends all of a command: what still runs its line, what carries its mark, and what it left in containers.
#   end_command <folder of the commands> <command id> <commands that run> <marks>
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
    elif is_marked "$4" "$2"; then
        end_leftovers "$2" || return 1
    fi
    end_in_containers "$1" "$2"
}

main "$@"
