#!/bin/sh
# Ends a program with everything it started, and a part of a shell line the journal rewrote, found by its id. The
# scripts that stop the work of an agent read it, on a user's machine and in a container.

# How often a part is looked for before it counts as still running, and the seconds between two looks.
END_TRIES=5
END_PAUSE=0.3

# In a container the programs of every user are looked at, and a program may run in a terminal of its own there.
IN_CONTAINER=no

# The programs that stay when a part ends: agents, the scripts that run them, and programs that keep terminals open.
STAYING='(^|[ /])(claude|codex|tmux|screen|zellij|journal|launcher\.sh|wait-for-work\.sh|run-provider\.sh)(:| |$)'
STAYING="$STAYING|(^|[ /])(run-subagents\.sh|run-process\.sh|journal-provider[a-z-]*(\.sh)?)( |\$)"
STAYING="$STAYING|/claude/versions/|/claude-code/"
# Programs one command starts for every other on the machine, such as the machine Docker itself runs in.
STAYING="$STAYING|(^|[ /])(colima|limactl|qemu-system[^ ]*|vfkit|gvproxy|krunkit)( |\$)"
STAYING="$STAYING|(^|[ /])(podman|dockerd|containerd|orbstack)( |\$)"
STAYING="$STAYING|(^|[ /])(adb|watchman|sccache|ssh-agent|gpg-agent|git-credential-cache--daemon|launchd)( |\$)"

# The command line of the journal's command executor, or of the setsid that becomes it. The last group but one is the id
# of its part.
EXECUTOR='(setsid )?([^ ]*/)?((ba|da|z)?sh )?([^ ]*/)?journal-command-executor (--[a-z]+ )?([0-9A-Za-z]{26})( .*)?$'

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
        # A list without this script itself is not whole, so it cannot tell that a part ended.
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
    [ "$(printf '%s' "$1" | wc -l | tr -d ' ')" = 0 ] &&
        printf '%s\n' "$1" | LC_ALL=C grep -Eqi '^[0-7][0-9A-HJKMNP-TV-Z]{25}$'
}

# Ends the line of each executor, unless a line holds this script or something above it: then it ends nothing. The shell
# of a line goes before what it started, so it does not go on with the rest of its line.
end_lines() {
    local executor protected pid all
    protected=" $(ancestors_of "$1" "$$" | tr '\n' ' ') 1 "
    all=
    for executor in $3; do
        for pid in $(tree_of "$1" "$(line_of "$1" "$2" "$executor")"); do
            case "$protected" in *" $pid "*) return 1 ;; esac
            all="$pid $all"
        done
    done
    # shellcheck disable=SC2086
    end_programs $all
}

# Ends what a part left running after it ended itself, such as a browser in a session of its own, found by the mark the
# executor gave it, until nothing with the mark is left; 1 when something of it still runs. It ends nothing at all when
# one of them has to stay.
end_leftovers() {
    local marks processes marked pid tries
    tries=0
    while :; do
        # The marks come first, so what started a program is in the list as well.
        marks=$(list_marks)
        processes=$(list_processes)
        [ -n "$(parent_of "$processes" "$$")" ] || return 1
        marks=$(marks_beside_others "$marks" "$processes" "$1")
        marked=$(marked_with "$marks" "$processes" "$1")
        [ -n "$marked" ] || return 0
        for pid in $marked; do
            is_leftover "$processes" "$pid" || return 0
        done
        [ "$tries" -lt "$END_TRIES" ] || return 1
        tries=$((tries + 1))
        # shellcheck disable=SC2046
        end_programs $(with_unmarked_children "$marks" "$processes" "$marked")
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
# one. The rest of an environment never leaves the pipe that reads it. A Mac hides the environment of its own programs.
list_marks() {
    local pid
    if [ -d /proc/self ]; then
        for pid in $(LC_ALL=C grep -ls JOURNAL_SEGMENT= /proc/[0-9]*/environ | cut -d / -f 3); do
            mark_of "$pid" | sed "s/^/$pid /"
        done
    else
        ps -xwwE -o pid=,command= -U "$(id -u)" | LC_ALL=C grep ' JOURNAL_SEGMENT=' |
            LC_ALL=C grep -Ev 'JOURNAL_SEGMENT=.*JOURNAL_SEGMENT=' |
            LC_ALL=C sed -En 's/^ *([0-9]+) .* JOURNAL_SEGMENT=([0-9A-Za-z]+)( .*)?$/\1 \2/p'
    fi
}

# The mark in the environment of a process on a Linux machine.
mark_of() {
    { tr '\000\n' '\n ' < "/proc/$1/environ"; } 2> /dev/null |
        LC_ALL=C sed -n 's/^JOURNAL_SEGMENT=\([0-9A-Za-z]*\)$/\1/p' | tail -n 1
}

# The marks, with each executor of another part given to that part. A command the part started may start one: that one
# still has the mark it was started with, and only its command gets its own.
#   marks_beside_others <marks> <processes> <part id>
marks_beside_others() {
    local others pid mark
    others=$(printf '%s\n' "$2" | LC_ALL=C sed -En "s#^([0-9]+) [0-9]+ $EXECUTOR#\\1 \\8#p" | sed "/ $3\$/d")
    printf '%s\n' "$1" | while read -r pid mark; do
        printf '%s\n' "$others" | grep -q "^$pid " || printf '%s %s\n' "$pid" "$mark"
    done
    printf '%s\n' "$others"
}

# The processes whose own mark is the part. One that only mentions a mark in its command line is none, and neither is
# one that became the command of another part since the marks were read.
#   marked_with <marks> <processes> <part id>
marked_with() {
    local pid
    for pid in $(printf '%s\n' "$1" | sed -n "s/^\([0-9]*\) $3\$/\1/p"); do
        [ ! -d /proc/self ] || [ "$(mark_of "$pid")" = "$3" ] || continue
        [ "$pid" = 1 ] || printf '%s\n' "$2" | LC_ALL=C grep -E "^$pid " | LC_ALL=C grep -Fv JOURNAL_SEGMENT= |
            cut -d ' ' -f 1
    done
    return 0
}

# The processes, and what they started that lost its mark, such as a command run as another user; what has a mark of
# another part stays out.
with_unmarked_children() {
    local pid child
    for pid in $3; do
        for child in $(printf '%s\n' "$2" | sed -n "s/^\([0-9]*\) $pid .*/\1/p"); do
            printf '%s\n' "$1" | grep -q "^$child " || with_unmarked_children "$1" "$2" "$child"
        done
        printf '%s\n' "$pid"
    done
}

# Whether the marked process may end: neither it nor anything above it stays, it is not above this script, and it runs
# in no terminal of its own.
is_leftover() {
    local above terminal
    case " $(ancestors_of "$1" "$$" | tr '\n' ' ')" in *" $2 "*) return 1 ;; esac
    for above in $(ancestors_of "$1" "$2"); do
        printf '%s\n' "$1" | sed -n "s/^$above [0-9]* //p" | cut -d ' ' -f 1-3 |
            LC_ALL=C grep -Eiq "$STAYING" && return 1
    done
    [ "$IN_CONTAINER" = no ] || return 0
    terminal=$(terminal_of "$2")
    [ -z "$terminal" ] || [ "$terminal" = "$(terminal_of "$$")" ]
}

# The terminal the process runs in; nothing for one without.
terminal_of() {
    if [ -d /proc/self ]; then
        sed 's/.*) //' "/proc/$1/stat" 2> /dev/null | cut -d ' ' -f 5 | grep -vx 0
    else
        ps -o tty= -p "$1" | tr -d ' ' | grep -v '^?'
    fi
}

# Every process of this user, one on a line: its id, the id of its parent and its command line.
list_processes() {
    if [ -d /proc/self ]; then
        list_process_folders
    else
        ps -xww -o pid=,ppid=,args= -U "$(id -u)"
    fi | sed 's/^ *\([0-9][0-9]*\)  *\([0-9][0-9]*\)  */\1 \2 /'
}

# The same from the folders of a Linux machine, as the image of an agent has no ps. It never uses find for them: that
# breaks off when a process ends while it looks.
list_process_folders() {
    local folder user ids
    user=$(id -u)
    for folder in /proc/[0-9]*; do
        ids=$(sed -n 's/^PPid:[[:space:]]*//p; s/^Uid:[[:space:]]*\([0-9]*\).*/\1/p' "$folder/status" 2> /dev/null |
            tr '\n' ' ')
        # The parent stands first, then the user.
        [ "$IN_CONTAINER" = yes ] || [ "${ids#* }" = "$user " ] || continue
        printf '%s %s %s\n' "${folder##*/}" "${ids%% *}" "$({ tr '\000\n' '  ' < "$folder/cmdline"; } 2> /dev/null)"
    done
}

# Whether a process names the executor with the part, as the executor itself and the shell of its line do.
is_named_in() {
    printf '%s\n' "$1" | LC_ALL=C grep -Eq "journal-command-executor (--[a-z]+ )?$2([^0-9A-Za-z]|\$)"
}

# The processes that are the journal's command executor with the part as its own argument; one that only mentions the
# id, such as a search for it, is none.
executors_of() {
    printf '%s\n' "$1" | LC_ALL=C grep -E \
        "^[0-9]+ [0-9]+ ([^ ]*/)?(ba|da|z)?sh ([^ ]*/)?journal-command-executor (--[a-z]+ )?$2( |\$)" | cut -d ' ' -f 1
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
    local executor="journal-command-executor (--[a-z]+ )?$2"
    printf '%s\n' "$1" | LC_ALL=C grep -E "^$3 " | LC_ALL=C grep -Eq \
        "^[0-9]+ [0-9]+ -?([^ ]*/)?(ba|da|z)?sh ((-[a-z]+ )*-[a-z]*c .*|([^ ]*/)?)$executor([^0-9A-Za-z]|\$)"
}

parent_of() {
    printf '%s\n' "$1" | sed -n "s/^$2 \([0-9]*\) .*/\1/p"
}

# The process and every one above it.
ancestors_of() {
    local current
    current=$2
    while [ -n "$current" ] && [ "$current" -gt 1 ]; do
        printf '%s\n' "$current"
        current=$(parent_of "$1" "$current")
    done
}

# The process and every one under it, the deepest first.
tree_of() {
    local child
    for child in $(printf '%s\n' "$1" | sed -n "s/^\([0-9]*\) $2 .*/\1/p"); do
        tree_of "$1" "$child"
    done
    printf '%s\n' "$2"
}

# Ends the process and every one under it: all of them are named first, so none escapes when its parent ends.
#   end_tree <process id>
end_tree() {
    # shellcheck disable=SC2046
    end_programs $(tree_of "$(list_processes)" "$1")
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

# Asks the processes to end, and kills those that are still there after a short while.
end_programs() {
    local pid tries
    for pid in "$@"; do
        kill -TERM "$pid" 2> /dev/null
    done
    tries=0
    while [ "$tries" -lt 10 ] && any_alive "$@"; do
        sleep 0.3
        tries=$((tries + 1))
    done
    for pid in "$@"; do
        kill -KILL "$pid" 2> /dev/null
    done
    return 0
}

# Whether one of the processes still runs.
any_alive() {
    local pid
    for pid in "$@"; do
        kill -0 "$pid" 2> /dev/null && return 0
    done
    return 1
}
