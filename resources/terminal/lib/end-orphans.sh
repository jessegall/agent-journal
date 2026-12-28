# Ends in a container what a command left there without its mark: a program that was started with another environment
# and whose parent ended. A shell in the container reads it behind end-programs.sh, which ends the programs, and in the
# container of an agent the scripts that run and stop its commands do.

# The ticks in a second of /proc, the same on every machine.
TICKS=100
# The seconds the start of a command may be off, as each of its two clocks counts whole ones.
CLOCK_SECONDS=2
# The seconds in which a container starts its main program, which may give that program a session of its own.
BOOT_SECONDS=10
# The seconds between two looks. A program that only just starts has no environment yet.
LOOK_SECONDS=1
# The names of the variables the container gives each program, once they were read.
GIVEN_NAMES=
# The seconds before now that the machine outside asked for this shell, as it reads the times of commands then. The
# clock of that machine may be behind or ahead: no call to Docker takes longer than half a minute.
LATE_SECONDS=$(($(date +%s) - ${ASKED_AT:-$(date +%s)}))
[ "$LATE_SECONDS" -ge 0 ] && [ "$LATE_SECONDS" -le 30 ] || LATE_SECONDS=0

# What keeps the services of a container, or the containers of a Docker in it, what opens a shell in a container,
# databases and what stands at the socket of a project's Docker.
SERVING='(^|[ /])(containerd[^ ]*|dockerd[^ ]*|docker-proxy|rootlesskit|slirp4netns|vpnkit|fuse-overlayfs)( |$)'
SERVING="$SERVING|(^|[ /])journal-docker-door( |\$)"
SERVING="$SERVING|(^|[ /])(runc|crun|conmon|podman)[ :]"
SERVING="$SERVING|(^|[ /])(s6-[a-z-]+|runsv(dir)?|svlogd|supervisord|systemd[a-z-]*|dbus-daemon|crond?|r?syslogd)( |\$)"
SERVING="$SERVING|(^|[ /])(postgres|mysqld|mariadbd|mongod|redis-server|valkey-server|memcached)[ :]"

# Ends what was left since a command came to this container and no other command can have started, and prints each as
# journal-swept=<minutes>:<name>. Then journal-orphans=yes when something of it still runs, otherwise no; nothing when
# that cannot be known.
#   end_orphans <whether an agent started the container> <seconds since the command came> [<id>:<seconds>...]
end_orphans() {
    local is_owned="$1" first first_seen left='' names tries=0 pid start name
    IN_CONTAINER=yes
    first=$(print_tick_before "$2")
    shift 2
    [ -n "$first" ] && [ -n "$(print_main_frame)" ] || return 0
    GIVEN_NAMES=$(print_given_names)
    first_seen=$(print_orphans "$is_owned" "$first" "$@")
    if [ -n "$first_seen" ]; then
        sleep "$LOOK_SECONDS"
        left=$(print_orphans "$is_owned" "$first" "$@" | keep_lines "$first_seen")
    fi
    names=$(printf '%s\n' "$left" | print_names)
    while [ -n "$left" ] && [ "$tries" -lt "$END_TRIES" ]; do
        tries=$((tries + 1))
        # shellcheck disable=SC2046
        end_programs $(with_children "$(list_processes)" "$(printf '%s\n' "$left" | cut -d ' ' -f 1)" \
            "$(print_ids "$(list_marks)")")
        left=$(print_running "$left")
    done
    printf '%s\n' "$names" | while read -r pid start name; do
        [ -z "$pid" ] || [ -n "$(printf '%s\n' "$left" | keep_lines "$pid $start")" ] || echo "journal-swept=$name"
    done
    [ -z "$left" ] && echo journal-orphans=no || echo journal-orphans=yes
}

# Those of the programs, each with the tick it started at, that still run.
print_running() {
    # shellcheck disable=SC2046
    print_numbers $(printf '%s\n' "$1" | cut -d ' ' -f 1) | cut -d ' ' -f 1,5 | keep_lines "$1"
}

# Prints behind each line of a program the minutes it ran and its name.
print_names() {
    local pid start
    while read -r pid start; do
        [ -z "$pid" ] || printf '%s %s %s:%s\n' "$pid" "$start" "$(((NOW_TICK - start) / TICKS / 60))" \
            "$(print_name "$pid" | tr -c 'A-Za-z0-9._/ -' _)"
    done
}

# The name of the program and the files its command line names; any other word may hold a secret, so it stays out.
print_name() {
    local word name=''
    { tr '\000' '\n' < "/proc/$1/cmdline"; } 2> /dev/null | head -n 8 | {
        while IFS= read -r word; do
            if [ -z "$name" ]; then
                name=${word##*/}
            elif [ -f "/proc/$1/cwd/$word" ] || [ -f "/proc/$1/root$word" ]; then
                name="$name $word"
            fi
        done
        printf '%.100s' "${name:-unnamed}"
    }
}

# Ends the same in the container of an agent, where the commands themselves run; 1 when something of it still does.
#   end_orphans_here <folder of the processes> <process id>
end_orphans_here() (
    age=$(print_age_of "$1/$2.group")
    [ -n "$age" ] || return 0
    others=$(print_commands_here "$2")
    # shellcheck disable=SC2086
    ! end_orphans no "$age" $others | grep -qx journal-orphans=yes
)

# Prints every command but this one that runs in the container of the agent, each with the seconds since it started.
print_commands_here() {
    list_processes | LC_ALL=C sed -En "s#^([0-9]+) [0-9]+ $EXECUTOR#\\1 \\8#p" | grep -v " $1\$" | print_seconds
}

# Prints the same of every command with a shell in this container: that of another agent has no record here.
print_shells_here() {
    local pid id
    list_marks | while read -r pid id; do
        [ "$(print_numbers "$pid" | cut -d ' ' -f 2)" != 0 ] || printf '%s %s\n' "$pid" "$id"
    done | print_seconds
}

# Prints the id behind each process with the seconds since that process started.
print_seconds() {
    local pid id start
    while read -r pid id; do
        start=$(print_start_of "$pid")
        [ -z "$start" ] || printf '%s:%s ' "$id" "$(((NOW_TICK - start) / TICKS))"
    done
}

# Prints journal-orphans=yes when something may be left since a command came to this container. Its end then needs what
# is known of the container and of other commands.
#   print_orphans_state <seconds since the command came>
print_orphans_state() {
    local first
    first=$(print_tick_before "$1")
    [ -z "$first" ] || [ -z "$(print_orphans yes "$first")" ] || echo journal-orphans=yes
}

# Every program that was left since the tick: its id and the tick it started at. One that another command can have
# started, as that one came to the container before it, stays out.
#   print_orphans <whether an agent started the container> <first tick> [<id>:<seconds>...]
print_orphans() {
    local is_owned="$1" first="$2" main pid parent session terminal start frame
    shift 2
    main=$(print_main_frame)
    [ -n "$main" ] || return 0
    print_numbers | while read -r pid parent session terminal start frame; do
        # The main program and what it started have its session; a copy it made of itself has its stack.
        [ "$parent" -le 1 ] && [ "$pid" -ne 1 ] && [ "$session" -ne 1 ] && [ "$frame" != "$main" ] || continue
        [ "$start" -ge "$first" ] && [ "$pid" -ne "$$" ] || continue
        ! is_after_another "$start" "$@" || continue
        is_orphan "$is_owned" "$pid" "$parent" "$session" "$terminal" "$start" "$@" || continue
        [ "$parent" -ne 1 ] || ! is_in_postgres || continue
        printf '%s %s\n' "$pid" "$start"
    done
}

# Whether another command came to the container before the tick: is_after_another <tick> [<id>:<seconds>...]
is_after_another() {
    local start="$1" other
    shift
    for other in "$@"; do
        [ "$start" -lt "$(print_tick_before "${other#*:}")" ] || return 0
    done
    return 1
}

# Whether nothing but an ended command can have started the program: it lost the environment the container gives, or it
# has that one without the mark of a running command in a container an agent started.
#   is_orphan <whether an agent started the container> <its id, parent, session, terminal and tick> [<id>:<seconds>...]
is_orphan() {
    local is_owned="$1" pid="$2" parent="$3" session="$4" terminal="$5" start="$6" environment mark
    shift 6
    { true < "/proc/$pid/environ"; } 2> /dev/null || return 1
    # Services of the container itself may have a group of their own.
    is_in_same_group "$pid" || return 1
    ! is_service "$pid" || return 1
    environment=$(read_environment "$pid")
    mark=$(printf '%s\n' "$environment" | sed -n 's/^JOURNAL_SEGMENT=//p')
    if [ -z "$mark" ] && ! has_environment "$environment"; then
        # Somebody may be at work in a terminal.
        [ "$parent" -eq 1 ] || [ "$terminal" -eq 0 ]
        return
    fi
    [ "$is_owned" = yes ] && [ "$parent" -eq 1 ] || return 1
    [ "$start" -ge "$(($(print_start_of 1) + BOOT_SECONDS * TICKS))" ] || return 1
    # The main program may start one in a session of its own, such as a browser.
    if [ -z "$mark" ]; then
        [ "$session" -ne "$pid" ]
        return
    fi
    ! is_mark_in_use "$mark" "$@"
}

# Whether the program belongs to the same control group as this shell, as the first line of each says.
is_in_same_group() {
    local group='' here=''
    { IFS= read -r group < "/proc/$1/cgroup"; } 2> /dev/null
    IFS= read -r here < /proc/self/cgroup
    [ "$group" = "$here" ]
}

# Whether the program keeps the services of the container running, or starts another one in it.
is_service() {
    { tr '\000' ' ' < "/proc/$1/cmdline"; } 2> /dev/null | LC_ALL=C grep -Eq "$SERVING"
}

# Whether the mark is that of a command that still runs: one of those named, or one with a shell here.
#   is_mark_in_use <mark> [<id>:<seconds>...]
is_mark_in_use() {
    local mark="$1" pid parent rest
    shift
    case " $* " in *" $mark:"*) return 0 ;; esac
    for pid in $(list_marks | sed -n "s/ $mark\$//p"); do
        read -r pid parent rest << NUMBERS
$(print_numbers "$pid")
NUMBERS
        [ "${parent:-1}" -ne 0 ] || return 0
    done
    return 1
}

# Whether the environment has every variable the container gives each program; also when that is not known.
has_environment() {
    local given
    given=${GIVEN_NAMES:-$(print_given_names)}
    [ -n "$given" ] || return 0
    ! printf '%s\n' "$given" | grep -Fqxv -e "$(printf '%s\n' "$1" | sed 's/=.*//')"
}

# The names of the variables the container gives each program: those of its main program that this shell has as well.
print_given_names() {
    read_environment 1 | sed 's/=.*//' | keep_lines "$(read_environment "$$" | sed 's/=.*//')"
}

# The variables of a program, one on a line; it never leaves the shell that reads it.
read_environment() {
    { tr '\000\n' '\n ' < "/proc/$1/environ"; } 2> /dev/null | LC_ALL=C grep -E '^[A-Za-z_][A-Za-z0-9_]*='
}

# Of the programs, or of all: the id, the parent, the session, the terminal, the tick it started at and where its stack
# begins. One that ended and waits for its parent is none.
#   print_numbers [<process id, or - for the lines of the input>...]
print_numbers() {
    local pid start='^([0-9]+) .*\) [^ZX] ([0-9]+) [0-9]+ ([0-9]+) ([0-9]+)'
    if [ "$#" -eq 0 ]; then
        set -- /proc/[0-9]*/stat
    else
        for pid in "$@"; do
            shift
            [ "$pid" = - ] || pid=/proc/$pid/stat
            set -- "$@" "$pid"
        done
    fi
    LC_ALL=C sed -En "s/$start( [0-9-]+){14} ([0-9]+)( [0-9]+){5} ([0-9]+) .*/\1 \2 \3 \4 \6 \8/p" "$@" 2> /dev/null
}

# Where the stack of the main program begins; nothing when this shell may not see it.
print_main_frame() {
    print_numbers 1 | sed 's/.* //' | grep -vx 0
}

print_start_of() {
    print_numbers "$1" | cut -d ' ' -f 5
}

# The tick that many seconds before this shell was asked for, and a little earlier.
print_tick_before() {
    [ -z "$NOW_TICK" ] || printf '%s\n' "$((NOW_TICK - ($1 + LATE_SECONDS + CLOCK_SECONDS) * TICKS))"
}

# Those lines of the input that are among the given ones.
keep_lines() {
    grep -Fx -e "${1:-none}"
}

# The tick this file was read at: the one a new program starts at.
NOW_TICK=$(sh -c 'cat "/proc/$$/stat"' 2> /dev/null | print_numbers - | cut -d ' ' -f 5)
