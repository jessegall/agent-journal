#!/bin/sh
# Ends a program with everything it started, and a part of a shell line the journal rewrote, found by its id. The
# scripts that stop the work of an agent read it, on a user's machine and in a container.

# How often a part is looked for before it counts as still running, and the seconds between two looks.
END_TRIES=5
END_PAUSE=0.3

# In a container a command reached with docker, all it started is its own: the programs of every user are looked at, and
# none stays.
IN_CONTAINER=no

# The programs that stay when a part ends: the provider and programs that keep terminals open.
STAYING='(^|[ /])(tmux|screen|zellij|journal)(:| |$)'
STAYING="$STAYING|(^|[ /])journal-provider[a-z-]*(\.sh)?( |\$)"
# Programs one command starts for every other on the machine, such as the machine Docker itself runs in.
STAYING="$STAYING|(^|[ /])(colima|limactl|qemu-system[^ ]*|vfkit|gvproxy|krunkit)( |\$)"
STAYING="$STAYING|(^|[ /])(podman|dockerd|containerd|orbstack)( |\$)"
STAYING="$STAYING|(^|[ /])(adb|watchman|sccache|ssh-agent|gpg-agent|git-credential-cache--daemon|launchd)( |\$)"

# The script names given by optional parts of the bundle, with any further programs that stay.
CHAT_LAUNCHER_PATTERN=
CHAT_WAITER_PATTERN=
PROCESS_RUNNER_PATTERN=
if [ -n "${JOURNAL_BUNDLE:-}" ]; then
    for program_file in "$JOURNAL_BUNDLE"/lib/programs/*.sh; do
        [ ! -f "$program_file" ] || . "$program_file"
    done
fi

# The agents themselves, as each driver names its own program, a pattern on each line.
for driver_programs in "${JOURNAL_BUNDLE:-}"/lib/staying/*.txt; do
    [ -s "$driver_programs" ] || continue
    while IFS= read -r driver_program || [ -n "$driver_program" ]; do
        # An empty pattern would let every program stay.
        [ -z "$driver_program" ] || STAYING="$STAYING|$driver_program"
    done < "$driver_programs"
done

# The command line of the journal's command executor, or of the setsid that becomes it. The last group but one is the id
# of its part.
EXECUTOR='(setsid )?([^ ]*/)?((ba|da|z)?sh )?([^ ]*/)?journal-command-executor (--[a-z]+ )?([0-9A-Za-z]{26})( .*)?$'

# What stands before an id in a command line of the journal: the executor of a part, or the start of a line that has one
# id for all of it, as a loop has.
BEFORE_ID='(journal-command-executor (--[a-z]+ )?|export JOURNAL_SEGMENT=)'

# Ends a part of a shell line with everything it started, and with the shell that runs its line. It gives 0 only once
# nothing of the part runs; 1 when something still does, or when what runs is no line of the journal.
#   end_part <part id>
end_part() {
    is_part_id "$1" && end_running "$1" && end_leftovers "$1"
}

# Ends the part while its executor runs.
end_running() {
    local part processes executors tries is_ended
    part=$1
    tries=0
    is_ended=no
    while [ "$tries" -lt "$END_TRIES" ]; do
        processes=$(list_processes)
        # A process list without this script cannot confirm that a part ended.
        [ -n "$(parent_of "$processes" "$$")" ] || return 1
        is_named_in "$processes" "$part" || return 0
        executors=$(executors_of "$processes" "$part")
        if [ -n "$executors" ]; then
            end_lines "$processes" "$part" "$executors" || return 1
            is_ended=yes
        elif [ "$is_ended" = yes ]; then
            # What still names the part is another program, such as a search for it.
            return 0
        fi
        # Between two rounds of a loop only the shell of the line runs: the next look finds its part again.
        tries=$((tries + 1))
        sleep "$END_PAUSE"
    done
    return 1
}

# Whether the text is a whole ULID and nothing else.
is_part_id() {
    [ "${#1}" -eq 26 ] || return 1
    case "$1" in [01234567]*) ;; *) return 1 ;; esac
    # Every letter and digit written out, as a range takes in other letters in some languages.
    case "$1" in *[!0123456789ABCDEFGHJKMNPQRSTVWXYZabcdefghjkmnpqrstvwxyz]*) return 1 ;; esac
}

# Ends the line of each executor, unless a line holds this script or something above it: then it ends nothing. The shell
# of a line goes before what it started, so it does not go on with the rest of its line.
end_lines() {
    local executor protected pid all
    protected=" $(ancestors_of "$1" "$$" | tr '\n' ' ') 1 "
    all=
    for executor in $3; do
        for pid in $(with_children "$1" "$(line_of "$1" "$2" "$executor")"); do
            case "$protected" in *" $pid "*) return 1 ;; esac
            all="$pid $all"
        done
    done
    # shellcheck disable=SC2086
    end_programs $all
}

# Ends what a part left running after it ended itself, such as a browser in a session of its own, found by the mark the
# executor gave it, until nothing with the mark is left; 1 when something of it still runs. On the machine of a user it
# ends nothing at all when one of them has to stay.
end_leftovers() {
    local marks processes marked others tries
    tries=0
    while :; do
        # The marks come first, so what started a program is in the list as well.
        marks=$(list_marks)
        processes=$(list_processes)
        [ -n "$(parent_of "$processes" "$$")" ] || return 1
        [ "$IN_CONTAINER" = yes ] || marks=$(correct_marks "$marks" "$processes" "$1")
        marked=$(marked_with "$marks" "$processes" "$1")
        [ -n "$marked" ] || return 0
        if [ "$IN_CONTAINER" = yes ]; then
            # shellcheck disable=SC2046,SC2086
            marked=$(print_endable $(print_sessions_of $marked))
            [ -n "$marked" ] || return 0
            others=
        else
            are_leftovers "$processes" "$marked" || return 0
            others=$(print_ids "$marks")
        fi
        [ "$tries" -lt "$END_TRIES" ] || return 1
        tries=$((tries + 1))
        # shellcheck disable=SC2046
        end_programs $(with_children "$processes" "$marked" "$others")
    done
}

# Ends in a container what the part left there, and says whether something of it still runs; nothing when the marks of
# some programs may not be read, as it cannot know then.
tell_leftovers() {
    IN_CONTAINER=yes
    if ! end_leftovers "$1"; then
        echo journal-left=yes
    elif reads_every_mark; then
        echo journal-left=no
    fi
}

# Those of the processes that may end in this container. A Postgres that is its main program takes the end of one it did
# not start for a crash and breaks off every connection, so there what lost its parent stays.
print_endable() {
    local pid
    if ! is_in_postgres; then
        printf '%s\n' "$@"
        return
    fi
    for pid in "$@"; do
        grep -Eqx 'PPid:[[:space:]]*1' "/proc/$pid/status" 2> /dev/null || printf '%s\n' "$pid"
    done
}

# Whether the main program of this container is a Postgres.
is_in_postgres() {
    [ "$(cat /proc/1/comm 2> /dev/null)" = postgres ]
}

# These processes and all others in their sessions. Docker gives each exec a session of its own, so a program of it is
# found there also when it was started without the mark. The sessions of the container and of this script stay out.
print_sessions_of() {
    local sessions session pid seen
    sessions=$(LC_ALL=C sed -En 's/^([0-9]+) .*\) [A-Za-z]( [0-9]+){2} ([0-9]+) .*/\1 \3/p' /proc/[0-9]*/stat \
        2> /dev/null)
    seen=" 0 $(printf '%s\n' "$sessions" | sed -En "s/^(1|$$) //p" | tr '\n' ' ') "
    for pid in "$@"; do
        printf '%s\n' "$pid"
        session=$(printf '%s\n' "$sessions" | sed -n "s/^$pid //p")
        case "$seen" in *" ${session:-0} "*) continue ;; esac
        seen="$seen$session "
        printf '%s\n' "$sessions" | sed -n "s/ $session\$//p"
    done
}

# Whether the marks of all programs can be read. One that ended while nobody asked for its end has no marks any more, and
# no command line.
reads_every_mark() {
    local folder
    for folder in /proc/[0-9]*; do
        { true < "$folder/environ"; } 2> /dev/null && continue
        [ -z "$({ tr -d '\000' < "$folder/cmdline"; } 2> /dev/null)" ] || return 1
    done
}

# Every process that carries a mark: its id and the id of its part. One with the mark of a newer part belongs to that
# one. A Mac hides the environment of its own programs.
list_marks() {
    if [ -d /proc/self ]; then
        print_marks /proc/[0-9]*/environ
    else
        ps -xwwE -o pid=,command= -U "$(id -u)" | LC_ALL=C grep ' JOURNAL_SEGMENT=' |
            LC_ALL=C grep -Ev 'JOURNAL_SEGMENT=.*JOURNAL_SEGMENT=' |
            LC_ALL=C sed -En 's/^ *([0-9]+) .* JOURNAL_SEGMENT=([0-9A-Za-z]+)( .*)?$/\1 \2/p'
    fi
}

# The marks in the environments of processes on a Linux machine.
#   print_marks <environ file>...
print_marks() {
    local marks files pid tries=0
    marks=$(read_marks "$@")
    # A process shows no environment for a moment while another program takes its place, as when setsid becomes what it
    # starts: it is read again. One without memory is over or belongs to the kernel.
    while [ "$tries" -lt 3 ]; do
        files=
        for pid in $(printf '%s\n' "$marks" | sed -n 's/^\([0-9]*\) ?$/\1/p'); do
            # One of another user never shows it here.
            [ ! -r "/proc/$pid/environ" ] || files="$files /proc/$pid/statm"
        done
        # shellcheck disable=SC2086
        [ -z "$files" ] || files=$(LC_ALL=C grep -ls '^[1-9]' $files | sed 's/statm$/environ/')
        [ -n "$files" ] || break
        sleep 0.1
        # shellcheck disable=SC2086
        marks=$(printf '%s\n' "$marks" | sed '/ ?$/d' && read_marks $files)
        tries=$((tries + 1))
    done
    printf '%s\n' "$marks" | sed '/ ?$/d'
}

# The mark in each environment, all read at once, and a question mark for one that shows nothing. The rest of an
# environment never leaves the pipe that reads it.
#   read_marks <environ file>...
read_marks() {
    print_files "$@" | tr '\000\n' '\n ' |
        LC_ALL=C sed -E 's#==> /[a-z]*/([0-9]*)[^ ]* <== #\n==> \1\n#g' | LC_ALL=C sed -En '
        # A name begins a process: the mark of the one before it is known then.
        /^==> [0-9]*$/{
            s/^==> (.*)$/\1 ?/
            x
            /^[0-9]+ [^-]*$/p
            d
        }
        /^ *$/d
        /^JOURNAL_SEGMENT=[0-9A-Za-z]*$/{
            s/^[^=]*=//
            H
            x
            s/^([0-9]*) .*\n/\1 /
            x
            d
        }
        x
        s/ \?$/ -/
        x'
}

# The files, each behind a line with its name, also when there is only one. An empty one ends the list.
print_files() {
    head -c 4194304 /dev/null "$@" /dev/null 2> /dev/null
}

# The marks, with each executor of another part given to that part. A command the part started may start one: that one
# still has the mark it was started with, and only its command gets its own.
#   correct_marks <marks> <processes> <part id>
correct_marks() {
    local others
    others=$(printf '%s\n' "$2" | LC_ALL=C sed -En "s#^([0-9]+) [0-9]+ $EXECUTOR#\\1 \\8#p" | sed "/ $3\$/d")
    printf '%s\n' "$1" | sed "$(printf '%s\n' "$others" | sed 's#^\([0-9]*\) .*#/^\1 /d#')"
    printf '%s\n' "$others"
}

# The first word of each line, all on one line with a space around each.
print_ids() {
    printf ' %s ' "$(printf '%s\n' "$1" | cut -d ' ' -f 1 | tr '\n' ' ')"
}

# The processes whose own mark is the part. One that became the command of another part since the marks were read is
# none, and on a Mac, which shows both in one, neither is one that only mentions a mark in its command line.
#   marked_with <marks> <processes> <part id>
marked_with() {
    local marks ids pid processes=$2
    marks=$(printf '%s\n' "$1" | sed -n "/ $3\$/p")
    [ -n "$marks" ] || return 0
    if [ -d /proc/self ]; then
        # shellcheck disable=SC2046
        marks=$(print_marks $(printf '%s\n' "$marks" | sed 's#^\([0-9]*\) .*#/proc/\1/environ#') | sed -n "/ $3\$/p")
    else
        processes=$(printf '%s\n' "$2" | LC_ALL=C grep -Fv JOURNAL_SEGMENT=)
    fi
    ids=$(print_ids "$processes")
    for pid in $(printf '%s\n' "$marks" | cut -d ' ' -f 1); do
        [ "$pid" != 1 ] || continue
        case "$ids" in *" $pid "*) printf '%s\n' "$pid" ;; esac
    done
}

# The processes with everything under them, each before the one that started it. What is in the last list stays out,
# with what is under it, such as a program with a mark of another part.
#   with_children <processes> <process ids> [<ids that stay out>]
with_children() {
    local pair pid pairs family is_grown=yes
    pairs=$(print_parents "$1")
    family=" $(printf '%s' "$2" | tr '\n' ' ') "
    while [ "$is_grown" = yes ]; do
        is_grown=no
        for pair in $pairs; do
            pid=${pair%:*}
            case "$family${3:-}" in *" $pid "*) continue ;; esac
            case "$family" in *" ${pair#*:} "*) family=" $pid$family" is_grown=yes ;; esac
        done
    done
    # shellcheck disable=SC2086
    printf '%s\n' $family
}

# Whether all of the marked processes may end: neither one of them nor anything above it stays, none is above this
# script, and none runs in a terminal of its own.
#   are_leftovers <processes> <process ids>
are_leftovers() {
    local pid protected staying terminal other
    protected=" $(ancestors_of "$1" "$$" | tr '\n' ' ')"
    for pid in $2; do
        case "$protected" in *" $pid "*) return 1 ;; esac
    done
    staying=$(print_ids "$(printf '%s\n' "$1" | cut -d ' ' -f 1,3-5 | LC_ALL=C grep -Ei "$STAYING")")
    # shellcheck disable=SC2086
    for pid in $(ancestors_of "$1" $2); do
        case "$staying" in *" $pid "*) return 1 ;; esac
    done
    terminal=$(print_terminals "$$")
    # shellcheck disable=SC2086
    for other in $(print_terminals $2); do
        [ "$other" = "$terminal" ] || return 1
    done
}

# The terminals the processes run in, each once; nothing for those without.
print_terminals() {
    if [ -d /proc/self ]; then
        # shellcheck disable=SC2046
        sed 's/.*) //' $(printf '/proc/%s/stat\n' "$@") 2> /dev/null | cut -d ' ' -f 5 | grep -vx 0
    else
        ps -o tty= -p "$(IFS=, && printf '%s' "$*")" | tr -d ' ' | grep -v '^?'
    fi | sort -u
}

# Every process of this user, one on a line: its id, the id of its parent and its command line.
list_processes() {
    if [ -d /proc/self ]; then
        list_process_folders
    else
        ps -xww -o pid=,ppid=,args= -U "$(id -u)"
    fi | sed 's/^ *\([0-9][0-9]*\)  *\([0-9][0-9]*\)  */\1 \2 /'
}

# Reads the marks before the process list, so anything that starts between the two appears in the process list.
read_running_commands() {
    MARKS=$(list_marks)
    PROCESSES=$(list_processes)
    RUNNING=$(list_running "$PROCESSES")
}

# The IDs of commands with a runner, each surrounded by spaces: list_running <processes>
list_running() {
    printf ' %s ' "$({
        printf '%s\n' "$1" | LC_ALL=C grep -Eo 'journal-command-executor (--[a-z]+ )?[0-9A-Za-z]{26}( |$)' |
            LC_ALL=C sed -E 's/ $//; s/^.* //'
        print_marked_lines "$1" | cut -d ' ' -f 2
        print_process_ids "$1"
    } | sort -u | tr '\n' ' ')"
}

# The IDs of the processes a runner of the journal waits for: print_process_ids <processes>
print_process_ids() {
    [ -n "$PROCESS_RUNNER_PATTERN" ] || return 0
    printf '%s\n' "$1" |
        LC_ALL=C sed -En "s#^.*$PROCESS_RUNNER_PATTERN .*/[0-9A-Za-z]{26} ([0-9A-Za-z]{26}) .*#\\1#p"
}

# Reads processes for maintenance only when there is a record whose owner may still be running.
read_sweep_processes() {
    local newline='
'
    [ -n "${PROCESSES:-}" ] || PROCESSES=$(list_processes)
    case "$newline$PROCESSES" in *"$newline$$ "*) return 0 ;; esac
    return 1
}

# The same from the folders of a Linux machine, all read at once, as the image of an agent has no ps. It never uses find
# for them: that breaks off when a process ends while it looks.
list_process_folders() {
    local folder files='' user='[0-9]+'
    [ "$IN_CONTAINER" = yes ] || user=$(id -u)
    for folder in /proc/[0-9]*; do
        files="$files $folder/status $folder/cmdline"
    done
    # shellcheck disable=SC2086
    print_files $files | tr '\000' ' ' | LC_ALL=C sed -En '
        # Of the status only the parent and the user count.
        /^==> \/proc\/[0-9]+\/status <==$/,/^==> \/proc\/[0-9]+\/cmdline <==$/{
            /^(==> |PPid:|Uid:)/!d
        }
        # A name begins the next process: the one before it is whole then.
        /^==> \/(proc\/[0-9]+\/status|dev\/null) <==$/{
            x
            s/\n/ /g
            s/^==> \/proc\/([0-9]+)[^ ]* <== PPid:[[:space:]]*([0-9]+) Uid:[[:space:]]*'"$user"'[[:space:]]/\1 \2 /
            s/^([0-9]+ [0-9]+ )[0-9[:space:]]*==> [^ ]* <== ?/\1/p
            d
        }
        H'
}

# Whether a process names the executor with the part, as the executor itself and the shell of its line do, or runs a
# line with that id.
is_named_in() {
    printf '%s\n' "$1" | LC_ALL=C grep -Eq "$BEFORE_ID$2([^0-9A-Za-z]|\$)"
}

# The processes that are the journal's command executor with the part as its own argument, or the shell of a line with
# that id; one that only mentions the id, such as a search for it, is none.
executors_of() {
    printf '%s\n' "$1" | LC_ALL=C grep -E \
        "^[0-9]+ [0-9]+ ([^ ]*/)?(ba|da|z)?sh ([^ ]*/)?journal-command-executor (--[a-z]+ )?$2( |\$)" | cut -d ' ' -f 1
    print_marked_lines "$1" | sed -n "s/ $2\$//p"
}

# The shells that run a line with one id for all of it, such as a loop, each with that id. A subshell that line leaves
# has its command line as well, and no mark of its own.
#   print_marked_lines <processes>
print_marked_lines() {
    printf '%s\n' "$1" | LC_ALL=C sed -En '
        /^[0-9]+ [0-9]+ -?([^ ]*\/)?(ba|da|z)?sh (-[a-z]+ )*-[a-z]*c .*export JOURNAL_SEGMENT=/{
            s/export JOURNAL_SEGMENT=([0-9A-Za-z]{26});.*/|\1/
            s/^([0-9]+) .*\|([0-9A-Za-z]{26})$/\1 \2/p
        }'
}

# The process that runs the whole line of the executor: the highest shell above it whose own line holds the part, or
# the executor itself when no such shell is left. Nothing above that shell belongs to the line.
line_of() {
    local current parent
    current=$3
    while parent=$(parent_of "$1" "$current") && [ -n "$parent" ] && runs_line "$1" "$2" "$parent"; do
        current=$parent
    done
    printf '%s\n' "$current"
}

# Whether the process is a shell with a line that holds the part, or the executor of the part.
runs_line() {
    local executor="$BEFORE_ID$2"
    printf '%s\n' "$1" | LC_ALL=C grep -E "^$3 " | LC_ALL=C grep -Eq \
        "^[0-9]+ [0-9]+ -?([^ ]*/)?(ba|da|z)?sh ((-[a-z]+ )*-[a-z]*c .*|([^ ]*/)?)$executor([^0-9A-Za-z]|\$)"
}

parent_of() {
    printf '%s\n' "$1" | sed -n "s/^$2 \([0-9]*\) .*/\1/p"
}

# The parent of every process, as words such as 12:1. A walk through them starts no program.
print_parents() {
    printf '%s\n' "$1" | sed 's/^\([0-9]*\) \([0-9]*\) .*/\1:\2/'
}

# The processes and every one above them, each once.
#   ancestors_of <processes> <process id>...
ancestors_of() {
    local pairs pair current parent seen=' '
    pairs=$(print_parents "$1")
    shift
    for current in "$@"; do
        while [ -n "$current" ] && [ "$current" -gt 1 ]; do
            case "$seen" in *" $current "*) break ;; esac
            seen="$seen$current "
            printf '%s\n' "$current"
            parent=
            for pair in $pairs; do
                case "$pair" in "$current":*) parent=${pair#*:} && break ;; esac
            done
            current=$parent
        done
    done
}

# Ends the process and every one under it: all of them are named first, so none escapes when its parent ends.
#   end_tree <process id>
end_tree() {
    # shellcheck disable=SC2046
    end_programs $(with_children "$(list_processes)" "$1")
}

# Ends every program of the process group, also those whose parent ended before them.
end_group() {
    local tries=0
    kill -TERM -- "-$1" 2> /dev/null || return 0
    while [ "$tries" -lt 10 ] && kill -0 -- "-$1" 2> /dev/null; do
        sleep 0.3
        tries=$((tries + 1))
    done
    kill -KILL -- "-$1" 2> /dev/null
    return 0
}

# Asks the processes to end, and kills those that are still there after a short while with all they started since. The
# command of another part that one of them started is left alone.
end_programs() {
    local pid tries left processes others
    for pid in "$@"; do
        kill -TERM "$pid" 2> /dev/null
    done
    tries=0
    left=$(print_alive "$@")
    while [ "$tries" -lt 10 ] && [ -n "$left" ]; do
        sleep 0.3
        tries=$((tries + 1))
        left=$(print_alive "$@")
    done
    [ -n "$left" ] || return 0
    processes=$(list_processes)
    others=$(print_ids "$(printf '%s\n' "$processes" | LC_ALL=C grep -E "^[0-9]+ [0-9]+ $EXECUTOR")")
    for pid in $(with_children "$processes" "$left" "$others"); do
        kill -KILL "$pid" 2> /dev/null
    done
    return 0
}

# Those of the processes that still run.
print_alive() {
    local pid
    for pid in "$@"; do
        ! kill -0 "$pid" 2> /dev/null || printf '%s\n' "$pid"
    done
}

# Whether the journal command of the chat still runs, or the waiter beside its driver.
#   is_chat_running <processes> <chat folder>
is_chat_running() {
    local pid=''
    # A chat that ended has neither file, and then this starts no program.
    [ ! -f "$2/running.json" ] || pid=$(HOME=/dev/null jq -r '.pid // empty' "$2/running.json" 2> /dev/null)
    matches_program "$1" "$pid" "$CHAT_LAUNCHER_PATTERN" && return 0
    pid=''
    [ ! -f "$2/wake.lock/pid" ] || read -r pid 2> /dev/null < "$2/wake.lock/pid" || :
    matches_program "$1" "$pid" "$CHAT_WAITER_PATTERN"
}

# Whether the process with this id matches the script that recorded it.
matches_program() {
    [ -n "$2" ] && [ -n "$3" ] && printf '%s\n' "$1" | grep -q "^$2 .*$3"
}
