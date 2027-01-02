#!/bin/sh
# Ends what commands left running on this machine and in containers, and runs maintenance for finished chats.

#   end-commands.sh --check <folder of the chats> [<origin>]   looks after all chats
#   end-commands.sh --ended <chat folder>                      ends all commands of this chat
#   end-commands.sh --left <chat folder>                       ends what finished commands of this chat left
set -u

case "$0" in */*) bundle=${0%/*} ;; *) bundle=. ;; esac
JOURNAL_BUNDLE=$(cd "$bundle" && pwd)
NEWLINE='
'
# How many minutes marks of started agents and session context reports are kept.
SESSION_FILES_MINUTES=4320

. "$JOURNAL_BUNDLE/lib/end-programs.sh"
. "$JOURNAL_BUNDLE/lib/container-programs.sh"
. "$JOURNAL_BUNDLE/lib/copies-folder.sh"
. "$JOURNAL_BUNDLE/lib/sweep-containers.sh"
. "$JOURNAL_BUNDLE/lib/signed-request.sh"

main() {
    local files markers
    PROCESSES=''
    if [ "$1" = --check ]; then
        check_lock="$2/.commands-check"
        markers=$(claim_check "$2" "$check_lock") || return 0
        trap 'rm -f -- "$check_lock"' 0
        trap 'exit 1' HUP INT TERM
        look_at_chats=yes look_at_copies=yes look_at_containers=yes measure_folders=yes
        case "$markers" in *"/.chats-checked$NEWLINE"*|*"/.chats-checked") look_at_chats=no ;; esac
        case "$markers" in *"/.copies-checked$NEWLINE"*|*"/.copies-checked") look_at_copies=no ;; esac
        case "$markers" in *"/.copies-deferred$NEWLINE"*|*"/.copies-deferred") look_at_copies=no ;; esac
        case "$markers" in *"/.containers-checked$NEWLINE"*|*"/.containers-checked") look_at_containers=no ;; esac
        case "$markers" in *"/.temporary-measured$NEWLINE"*|*"/.temporary-measured") measure_folders=no ;; esac
        check_chats "$2" "${3:-}"
        return
    fi
    files=$(ls -d "$2"/commands/* 2> /dev/null)
    read_running_commands
    case "$1" in
        --ended) end_commands_of "$2" no "$files" ;;
        --left) end_commands_of "$2" yes "$files" ;;
    esac
}

# Looks for work left by commands, and for scheduled maintenance on the user's machine.
check_chats() {
    local chats=$1 origin=$2 files left=0
    load_sweepers
    [ -z "$origin" ] || report_after_restart "$chats" "$origin"
    if ! check_running_commands "$chats" "$origin"; then
        files=$(ls -d "$chats"/*/commands/* 2> /dev/null)
        read_running_commands
        [ -z "$origin" ] || sweep_commands "$chats" "$origin"
        sweep_chat_commands "$files" || left=1
    fi
    if [ "$look_at_chats" = yes ]; then
        sweep_session_files
        if [ -n "$origin" ]; then
            release_left_sign_ins "$chats"
            sweep_chats "$chats" "$origin"
            share_left_sessions "$chats"
            sweep_temporary_folders
        fi
        : > "$chats/.chats-checked"
    fi
    [ -n "$origin" ] || return "$left"
    if [ "$look_at_containers" = yes ] || [ ! -f "$chats/.containers-empty" ]; then
        sweep_containers "$chats" "$origin"
    fi
    if [ "$look_at_copies" = yes ]; then
        if machine_has_room || copies_waited_long "$chats"; then
            sweep_copies "$origin"
            if command -v sweep_clean_copies > /dev/null; then
                remember_clean_copy_project "${chats%/.journal/*}"
                sweep_clean_copies
            fi
            sweep_dated_copies "$chats" "$origin"
            [ "$measure_folders" = no ] || send_folder_sizes "$chats" "$origin"
            : > "$chats/.copies-checked"
        else
            : > "$chats/.copies-deferred"
        fi
    fi
    return "$left"
}

# Says once after each start of the journal which commands and processes still run here, with the chats it looked in;
# the journal closes the others of those chats. Without an answer the next look tries again.
report_after_restart() {
    local chats=$1 started='' reported='' ids
    { read -r started < "$chats/.journal-started"; } 2> /dev/null || return 0
    { read -r reported < "$chats/.restart-reported"; } 2> /dev/null || :
    [ "$started" != "$reported" ] || return 0
    read_running_commands
    # A process list without this script itself is not whole, so what it lacks may still run.
    [ -n "$(parent_of "$PROCESSES" "$$")" ] || return 0
    ids=$(list_ids | tr '\n' ',')
    request_journal "$2" "restarted=$started&folders=$(print_chat_names "$chats")&alive=${ids%,}" > /dev/null || return 0
    printf '%s\n' "$started" > "$chats/.restart-reported"
}

# On macOS, one read serves all live commands. Any work to end uses fresh, separate reads of arguments and marks.
check_running_commands() {
    local plan answer
    [ ! -d /proc/self ] || return 1
    plan=$(print_check_inputs "$1" | read_check_inputs) || return 1
    case "$plan" in 'keep '*) ;; *) return 1 ;; esac
    [ -n "$2" ] && [ -n "${plan#keep }" ] || return 0
    answer=$(request_journal "$2" "running=${plan#keep }")
    sweep_wanted_copies "$2" "$answer"
    case "$answer" in
        '{}'|'{"ended":[],'*|'')
            return 0 ;;
    esac
    [ -z "$(print_answer ended "$answer")" ]
}

# Reads the command files before the process list, so no command started meanwhile appears to have ended.
print_check_inputs() {
    local file chat current='' line json pid
    for file in "$1"/*/commands/*; do
        [ -f "$file" ] || continue
        chat=${file%/commands/*}
        if [ "$chat" != "$current" ]; then
            current=$chat
            json='' pid=''
            if [ -f "$chat/running.json" ]; then
                {
                    while IFS= read -r line || [ -n "$line" ]; do
                        json="$json$line$NEWLINE"
                    done
                } 2> /dev/null < "$chat/running.json"
            fi
            if [ -f "$chat/wake.lock/pid" ]; then
                { IFS= read -r pid; } 2> /dev/null < "$chat/wake.lock/pid" || :
            fi
            printf 'launcher\000%s\000%s\000waiter\000%s\000%s\000' "$chat" "$json" "$chat" "$pid"
        fi
        file=${file##*/}
        printf 'command\000%s\000%s\000' "$chat" "${file%%.*}"
    done
    printf 'processes\000\000'
    ps -xwwE -o pid=,ppid=,args=
    printf '\000'
}

# Gives a list of IDs to check with the Journal only when every local command and its chat are alive.
read_check_inputs() {
    HOME=/dev/null jq -Rrse --arg self "$$" --arg launcher "$CHAT_LAUNCHER_PATTERN" --arg waiter "$CHAT_WAITER_PATTERN" \
        --arg runner "$PROCESS_RUNNER_PATTERN" '
        def id: "[0-9A-Za-z]{26}";
        def rows($kind): .[] | select(.[0] == $kind) | .[1:3];
        def program($pattern): $pattern != "" and test("(^|[ /])" + $pattern + "( |$)");
        def process:
            capture("^ *?(?<pid>[0-9]+) +[0-9]+ +(?<line>.*)$") |
            . + {args: (.line | sub("(?<!export) [A-Za-z_][A-Za-z0-9_]*=.*$"; ""))};
        def executor_id:
            capture("(^|[ /])journal-command-executor (--[a-z]+ )?(?<id>" + id + ")( |$)").id;
        def shell_id:
            capture("^(-?([^ ]*/)?(ba|da|z)?sh) (-[a-z]+ )*-[a-z]*c .*export JOURNAL_SEGMENT=(?<id>" +
                id + ");").id;
        def runner_id:
            select($runner != "") |
            capture($runner + " .*/" + id + " (?<id>" + id + ")( |$)").id;
        def mark_id:
            select(test("JOURNAL_SEGMENT=.*JOURNAL_SEGMENT=") | not) |
            capture(" JOURNAL_SEGMENT=(?<id>" + id + ")( |$)").id;

        split("\u0000") | [range(0; length - 1; 3) as $index | .[$index:$index+3]] as $inputs |
        [($inputs | rows("processes") | .[1] | split("\n")[] | process)] as $processes |
        select(any($processes[]; .pid == $self)) |
        INDEX($processes[]; .pid) as $by_pid |
        [($inputs | rows("launcher") | .[0] as $chat | (try (.[1] | fromjson | .pid) catch null) |
            select(. != null) | tostring | select($by_pid[.].args // "" | program($launcher)) | $chat),
         ($inputs | rows("waiter") | select($by_pid[.[1]].args // "" | program($waiter)) | .[0])] as $live_chats |
        [$processes[].args | executor_id, shell_id, runner_id] | unique as $live_commands |
        select(all($inputs | rows("command"); .[0] as $chat | .[1] as $command |
            ($live_chats | index($chat)) != null and ($live_commands | index($command)) != null)) |
        ($live_commands + [$processes[].line | mark_id] | unique) as $ids |
        "keep " + ($ids | join(","))
    ' 2> /dev/null
}

# Ends commands only in the chats that hold their records.
sweep_chat_commands() {
    local file chat current='' files='' left=0
    while IFS= read -r file; do
        [ -n "$file" ] || continue
        chat=${file%/commands/*}
        if [ -n "$current" ] && [ "$chat" != "$current" ]; then
            end_commands_of "$current" '' "$files" || left=1
            files=''
        fi
        current=$chat
        files="$files$file$NEWLINE"
    done << FILES
$1
FILES
    [ -z "$current" ] || end_commands_of "$current" '' "$files" || left=1
    return "$left"
}

# Removes the marks of started agents on this machine and the context reports of sessions that are old: an agent
# started that long ago is not started again, and a session that is back gets its report again.
sweep_session_files() {
    local started="${JOURNAL_SERVER_FOLDER:-}" context="${JOURNAL_CONTEXT_FOLDER:-${HOME:-}/.journal-context}"
    [ -n "$started" ] && [ -d "$started/subagents-started" ] &&
        find "$started/subagents-started" -mindepth 1 -maxdepth 1 -mmin "+$SESSION_FILES_MINUTES" \
        -exec rm -rf {} + 2> /dev/null || :
    [ -n "$context" ] && [ -d "$context" ] &&
        find "$context" -mindepth 1 -maxdepth 1 -name '*.json' -mmin "+$SESSION_FILES_MINUTES" \
        -exec rm -f {} + 2> /dev/null || :
}

# What only a user's machine has to look after; the image of an agent holds none of these files.
load_sweepers() {
    . "$JOURNAL_BUNDLE/lib/copy-state.sh"
    # Only there where Terminals are part of the journal.
    [ ! -f "$JOURNAL_BUNDLE/lib/clean-copy.sh" ] || . "$JOURNAL_BUNDLE/lib/clean-copy.sh"
    [ ! -f "$JOURNAL_BUNDLE/lib/journal-updates.sh" ] || . "$JOURNAL_BUNDLE/lib/journal-updates.sh"
    . "$JOURNAL_BUNDLE/lib/sweep-copies.sh"
    . "$JOURNAL_BUNDLE/lib/left-ends.sh"
    . "$JOURNAL_BUNDLE/lib/temporary-folder.sh"
    . "$JOURNAL_BUNDLE/lib/sweep-temporary.sh"
    . "$JOURNAL_BUNDLE/lib/sweep-chats.sh"
    . "$JOURNAL_BUNDLE/lib/share-sessions.sh"
}

# One terminal looks for all of them, once a minute. A look that broke off long ago holds back no other.
claim_check() {
    local markers lock=$2
    markers=$(find "$lock" "$1/.commands-checked" "$1/.chats-checked" "$1/.containers-checked" \
        "$1/.copies-checked" "$1/.copies-deferred" "$1/.temporary-measured" \
        -prune \( -name .commands-check -mmin +10 -o -name .commands-checked -mmin -1 \
        -o -name .chats-checked -mmin -10 -o -name .containers-checked -mmin "-$LOOK_MINUTES" \
        -o -name .copies-checked -mmin -60 -o -name .copies-deferred -mmin -10 \
        -o -name .temporary-measured -mmin -60 \) -print 2> /dev/null)
    case "$markers" in *"/.commands-checked$NEWLINE"*|*"/.commands-checked") return 1 ;; esac
    case "$markers" in
        *"/.commands-check$NEWLINE"*|*"/.commands-check")
            if [ -d "$lock" ]; then rmdir "$lock" 2> /dev/null
            else rm -f -- "$lock"; fi ;;
    esac
    (set -C; : > "$lock") 2> /dev/null || return 1
    : > "$1/.commands-checked"
    printf '%s' "$markers"
}

# The separate copies can wait when the one-minute load is at least the number of logical processors.
machine_has_room() {
    local load capacity brace averages
    if [ -r /proc/loadavg ]; then
        read -r load _ < /proc/loadavg || return 1
        capacity=$(getconf _NPROCESSORS_ONLN) || return 1
    else
        {
            read -r brace load averages && read -r capacity
        } << LOAD || return 1
$(sysctl -n vm.loadavg hw.logicalcpu 2> /dev/null)
LOAD
    fi
    [ "${load%%.*}" -lt "$capacity" ] 2> /dev/null
}

# Whether the separate copies were not looked at for three hours, so a machine that is always busy has its turn too.
#   copies_waited_long <folder of the chats>
copies_waited_long() {
    [ -z "$(find "$1/.copies-checked" -prune -mmin -180 -print 2> /dev/null)" ]
}

# Ends what still runs of commands that are over for the journal: their tool call, their process or their agent ended.
# One the journal does not know is left alone, as is every program without the id of a command.
#   sweep_commands <folder of the chats> <origin>
sweep_commands() {
    local ids id chat answer running='' ended='' swept=''
    ids=$(list_ids)
    [ -z "$ids" ] || running=$(printf '%s' "$ids" | tr '\n' ',')
    answer=$(request_journal "$2" "running=$running")
    sweep_wanted_copies "$2" "$answer"
    for id in $(print_answer ended "$answer"); do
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
    read_running_commands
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
    case "$2" in ''|'{}') return 0 ;; esac
    printf '%s' "$2" | HOME=/dev/null jq -r --arg name "$1" '.[$name] // [] | .[]' 2> /dev/null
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
    # A process list without this script cannot confirm that a command ended.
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
