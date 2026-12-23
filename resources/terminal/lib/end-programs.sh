#!/bin/sh
# Ends a program with everything it started, and a part of a shell line the journal rewrote, found by its id. The
# scripts that stop the work of an agent read it, on a user's machine and in a container.

# How often a part is looked for before it counts as still running, and the seconds between two looks.
END_TRIES=5
END_PAUSE=0.3

# Ends the running part of a shell line with everything it started, and with the shell that runs its line. It gives 0
# only once nothing of the part runs; 1 when something still does, or when what runs is no line of the journal.
#   end_part <part id>
end_part() {
    local part processes executors tries is_ended
    part=$1
    is_part_id "$part" || return 1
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
        [ "${ids#* }" = "$user " ] || continue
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
