#!/bin/sh
# Shared by the project's shell scripts: a lock that only one run holds at a time, kept as a folder naming its process.
#   . scripts/lib/lock.sh

# Takes the lock folder for this process; fails when another live process holds it. A lock whose process is gone
# is taken over.
acquire_lock() {
    local pid current marker result
    if mkdir "$1" 2>/dev/null; then
        claim_lock "$1"
        return 0
    fi
    lock_is_held "$1" && return 1
    pid=$(cat "$1/pid" 2>/dev/null) || pid=
    case $pid in *[!0-9]*) pid=invalid ;; esac
    marker="$1.after-${pid:-empty}"
    # A take-over lasts a moment, so a marker of a minute old is of one that was cut off.
    [ -z "$(find "$marker" -prune -mmin +1 2>/dev/null)" ] || rmdir "$marker" 2>/dev/null || :
    mkdir "$marker" 2>/dev/null || return 1
    current=$(cat "$1/pid" 2>/dev/null) || current=
    case $current in *[!0-9]*) current=invalid ;; esac
    result=1
    if [ "$current" = "$pid" ] && ! lock_is_held "$1"; then
        rm -rf "$1"
        if mkdir "$1" 2>/dev/null && claim_lock "$1"; then
            result=0
        fi
    fi
    rmdir "$marker"
    return "$result"
}

# Names this process in the lock folder, with when it started, as another process may get its number later.
claim_lock() {
    print_process_start "$$" > "$1/started"
    echo "$$" > "$1/pid"
}

# Prints when a process started, the same for as long as it runs; nothing when this machine cannot say.
print_process_start() {
    local folder=${LOCK_PROCESS_FOLDER:-/proc} line started
    # Linux counts from its own start, while the date ps gives moves when the clock is set.
    if [ -r "$folder/$1/stat" ]; then
        IFS= read -r line < "$folder/$1/stat" || return 0
        # The name before the last bracket may hold spaces; the start is the 20th word after it.
        # shellcheck disable=SC2086
        set -- ${line##*\) }
        printf '%s\n' "${20:-}"
        return
    fi
    started=$(LC_ALL=C TZ=UTC0 ps -o lstart= -p "$1" 2>/dev/null) || return 0
    printf '%s\n' "$started"
}

# Whether the lock folder names a process that still runs: the same number and, where both are known, the same start.
lock_is_held() {
    local pid started now
    pid=$(cat "$1/pid" 2>/dev/null) || pid=
    case $pid in
        '' | *[!0-9]* | 0)
            [ -d "$1" ] && [ -z "$(find "$1" -prune -mmin +1 2>/dev/null)" ]
            return ;;
    esac
    kill -0 "$pid" 2>/dev/null || return 1
    started=$(cat "$1/started" 2>/dev/null) || return 0
    [ -n "$started" ] || return 0
    now=$(print_process_start "$pid")
    [ -z "$now" ] || [ "$now" = "$started" ]
}

drop_lock() {
    rm -rf "$1"
}

# Drops the lock however this process ends.
drop_lock_at_exit() {
    # shellcheck disable=SC2064
    trap "drop_lock '$1'" EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
}
