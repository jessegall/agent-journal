#!/bin/sh
# Ends what the commands of agents left running, on this machine and in containers. Only commands with a file in the
# folder of their chat are looked at, so a program the journal did not start is never touched. The check also takes away
# the copies of the project that dismissed and deleted agents leave.
#   end-commands.sh --check <folder of the chats> [<origin>]   of a chat that runs what ended commands left, of one that
#                                   ended all, and of any command and container of an agent that is over for the journal
#   end-commands.sh --ended <chat folder>                      all of this chat
#   end-commands.sh --left <chat folder>                       what ended commands of this chat left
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
            if [ -n "${3:-}" ]; then
                sweep_commands "$2" "$3"
                sweep_containers "$2" "$3"
            fi
            for folder in "$2"/*/commands; do
                [ ! -d "$folder" ] || end_commands_of "${folder%/commands}" '' "$files" || left=1
            done
            # Last, as a copy with many files takes a while.
            [ -z "${3:-}" ] || sweep_copies "$3"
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

# Ends what still runs of commands that are over for the journal: their tool call, their process or their agent ended.
# One the journal does not know is left alone, as is every program without the id of a command.
#   sweep_commands <folder of the chats> <origin>
sweep_commands() {
    local ids id chat ended='' swept=''
    ids=$(list_ids)
    [ -n "$ids" ] || return 0
    for id in $(request_ended "$2" "running=$(printf '%s' "$ids" | tr '\n' ',')"); do
        # Only a command the journal was asked about can end.
        printf '%s\n' "$ids" | grep -Fqx -e "$id" || continue
        chat=$(chat_of "$1" "$id")
        if [ -n "$chat" ]; then
            end_command "$chat/commands" "$id" "$PROCESSES" "$MARKS"
        else
            end_part "$id"
        fi
        ended="$ended $id"
    done
    [ -n "$ended" ] || return 0
    # A command counts as ended only once a new look finds nothing of it.
    MARKS=$(list_marks)
    PROCESSES=$(list_processes)
    ids=$(list_ids)
    for id in $ended; do
        printf '%s\n' "$ids" | grep -Fqx -e "$id" || swept="$swept,$id"
    done
    [ -z "$swept" ] || request_ended "$2" "swept=${swept#,}" > /dev/null
}

# Stops the containers that go on by themselves once the subagent that started them is over for the journal, and removes
# them once its copy of the project is gone. Only one the journal's docker labelled for one of these chats counts.
#   sweep_containers <folder of the chats> <origin>
sweep_containers() {
    local all left run
    command -v docker > /dev/null 2>&1 || return 0
    all=$(mktemp) || return 0
    run_for_a_while "$all" docker ps --all --no-trunc --filter label=journal.chat --format \
        '{{.State}}|{{.ID}}|{{.Names}}|{{.Label "journal.folder"}}|{{.Label "journal.chat"}}' < /dev/null
    left=$(print_left_containers "$1" < "$all")
    rm -f -- "$all"
    [ -n "$left" ] || return 0
    for run in $(request_ended "$2" "runs=$(printf '%s\n' "$left" | cut -d ' ' -f 1 | sort -u | paste -sd, -)"); do
        is_part_id "$run" || continue
        clear_containers "$2" "$run" "$(printf '%s\n' "$left" | sed -n "s/^$run //p")"
    done
}

# Those that still run, or whose copy of the project is gone: the run that started each, what it needs, its id and name.
#   print_left_containers <folder of the chats> < <lines of docker>
print_left_containers() {
    local state id name folder chat
    while IFS='|' read -r state id name folder chat; do
        case "$chat" in "$1"/*) ;; *) continue ;; esac
        if is_copy_gone "$folder"; then
            state=removed
        else
            case "$state" in running | paused | restarting) state=stopped ;; *) continue ;; esac
        fi
        printf '%s %s %s %s\n' "${chat##*/}" "$state" "$id" "$name"
    done
}

# Whether the folder was a copy the journal made for a subagent, and is there no more.
is_copy_gone() {
    case "$1" in "$HOME/.local/share/journal/worktrees/"*) [ ! -d "$1" ] ;; *) return 1 ;; esac
}

# Stops or removes the containers of one run and reports their names.
#   clear_containers <origin> <run> <lines of what each needs, its id and its name>
clear_containers() {
    local output state id name stopped='' removed=''
    output=$(mktemp) || return 0
    while read -r state id name; do
        if [ "$state" = removed ]; then
            run_for_a_while "$output" docker rm --force --volumes "$id" < /dev/null && removed="$removed,$name"
        else
            run_for_a_while "$output" docker stop --time 3 "$id" < /dev/null && stopped="$stopped,$name"
        fi
    done << LINES
$3
LINES
    rm -f -- "$output"
    [ -z "$stopped$removed" ] ||
        request_ended "$1" "run=$2&stopped=${stopped#,}&removed=${removed#,}" > /dev/null
}

# Takes away the copies of the project whose agents are dismissed or deleted. The copy of any other agent stays between
# its turns, with all the agent installed there; one the journal does not know is left alone.
#   sweep_copies <origin>
sweep_copies() {
    local worktrees="$HOME/.local/share/journal/worktrees" folder copy branch branches=''
    for folder in "$worktrees"/journal-*/; do
        [ -d "$folder" ] || return 0
        folder=${folder%/}
        branches="$branches,journal/${folder##*/journal-}"
    done
    for branch in $(request_ended "$1" "copies=${branches#,}"); do
        # Only a copy the journal was asked about can go.
        case "$branches," in *",$branch,"*) ;; *) continue ;; esac
        for copy in "$worktrees/journal-${branch#journal/}"/*/; do
            remove_copy "${copy%/}" "$branch"
        done
    done
}

# Takes a copy with its branch away, unless its work is on no other branch yet; git itself keeps one with changed files.
#   remove_copy <copy> <branch>
remove_copy() {
    local root current branches
    root=$(git -C "$1" worktree list --porcelain 2> /dev/null | sed -n '1s/^worktree //p')
    [ -n "$root" ] || return 0
    current=$(git -C "$1" symbolic-ref --quiet HEAD) || current=none
    branches=$(git -C "$1" for-each-ref --contains HEAD --format '%(refname)' refs/heads 2> /dev/null) || return 0
    [ -n "$branches" ] || return 0
    printf '%s\n' "$branches" | grep -Fqvx -e "$current" || return 0
    git -C "$root" worktree remove "$1" 2> /dev/null || return 0
    git -C "$root" branch -d "$2" > /dev/null 2>&1
    rmdir "$(dirname "$1")" 2> /dev/null
}

# The commands of which something runs, each once: by the marks, by the programs that wait for a part of a shell line,
# by the shells of lines with an id and by the runners of processes, whose chat folder ends with an id as well.
list_ids() {
    {
        printf '%s\n' "$MARKS" | cut -d ' ' -f 2
        printf '%s\n' "$PROCESSES" | LC_ALL=C sed -En "s#^[0-9]+ [0-9]+ $EXECUTOR#\\7#p"
        print_marked_lines "$PROCESSES" | cut -d ' ' -f 2
        printf '%s\n' "$PROCESSES" |
            LC_ALL=C sed -En 's#^.*run-process\.sh .*/[0-9A-Za-z]{26} ([0-9A-Za-z]{26}) .*#\1#p'
    } | LC_ALL=C grep -Ex '[0-9A-Za-z]{26}' | sort -u
}

# Sends the fields to the journal and prints the commands, runs or copies it says are over. The bearer reaches curl on
# its standard input, so no process listing shows it.
#   request_ended <origin> <fields>
request_ended() {
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent --fail \
        --max-time 20 --connect-timeout 5 --max-redirs 0 --data "$2" "$1/hooks/journal/terminal-commands" \
        2> /dev/null | jq -r '.ended // [] | .[]' 2> /dev/null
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
    [ -z "$pid" ] || ! printf '%s\n' "$1" | grep "^$pid .*launcher\.sh" > /dev/null || return 0
    pid=$(cat "$2/wake.lock/pid" 2> /dev/null)
    [ -n "$pid" ] && printf '%s\n' "$1" | grep "^$pid .*wait-for-work\.sh" > /dev/null
}

# Whether the program that waits for the command is there: the one before a part of a shell line, the shell of a line
# with an id, or the runner of a process.
is_command_running() {
    case "$1" in
        *"journal-command-executor $2 "* | *"journal-command-executor --"*" $2 "*) is_named_in "$1" "$2" && return 0 ;;
    esac
    case "$1" in
        *"export JOURNAL_SEGMENT=$2;"*) print_marked_lines "$1" | grep -q " $2\$" && return 0 ;;
    esac
    case "$1" in
        *run-process.sh*" $2 "*) printf '%s\n' "$1" | grep "run-process\.sh .* $2 " > /dev/null && return 0 ;;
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
    elif printf '%s\n' "$4" | grep " $2\$" > /dev/null; then
        end_leftovers "$2" || return 1
    fi
    end_in_containers "$1" "$2"
}

main "$@"
