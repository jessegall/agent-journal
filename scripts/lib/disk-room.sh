#!/bin/sh
# The disk a k3s on this machine stands on, and the guard that ends a step before that disk is full. Sourced by update.sh
# and the installer, beside image-cleanup.sh and process-tree.sh.

# The gigabytes that stay free while a step runs, less than a build needs before it starts.
STEP_SPACE_NEEDED=1

# The folder k3s keeps its images and containers in: its own setting, or where it keeps them by itself. For one that is not
# there the disk of the system is looked at.
print_k3s_data() {
    local folder=${JOURNAL_K3S_DATA:-}
    [ -n "$folder" ] || folder=$(sed -n "s/^data-dir: *[\"']*\([^\"' ]*\).*/\1/p" /etc/rancher/k3s/config.yaml 2> /dev/null) ||
        folder=
    folder=${folder:-/var/lib/rancher}
    [ -d "$folder" ] || folder=/
    printf '%s\n' "$folder"
}

# The gigabytes the disk of k3s keeps free. A cluster ends the pods of the journal when a twentieth of the disk is left, so
# it is a tenth of it.
read_k3s_share() {
    local kilobytes tenth
    kilobytes=$(df -Pk "$(print_k3s_data)" 2> /dev/null | sed -n '2s/^[^ ]*  *\([0-9][0-9]*\) .*$/\1/p')
    tenth=$(((${kilobytes:-0} / 10 + 1048575) / 1048576))
    [ "$tenth" -gt "$STEP_SPACE_NEEDED" ] || tenth=$STEP_SPACE_NEEDED
    printf '%s\n' "$tenth"
}

# The whole gigabytes free on the disk of k3s; nothing when it cannot be read.
read_k3s_room() {
    df -Pk "$(print_k3s_data)" 2> /dev/null | print_free_gigabytes
}

# Whether the disk of k3s keeps its share free after a step that takes this many gigabytes: has_k3s_room <gigabytes>
has_k3s_room() {
    local free
    free=$(read_k3s_room)
    [ -z "$free" ] || [ "$free" -ge $(($(read_k3s_share) + $1)) ]
}

# The line that names what is free on the disk of k3s and what a build of the journal needs: print_disk_refusal <text key>
print_disk_refusal() {
    local free
    free=$(cat "$INSTALL_WORK/disk-full" 2> /dev/null) || free=$(read_k3s_room)
    print_text "$1" free "$free" needed "$(($(read_k3s_share) + BUILD_SPACE_NEEDED))"
}

# Why a build did not end well: the disk when the guard ended it, and else the text named: print_unbuilt <disk key> <key>
print_unbuilt() {
    if [ -f "$INSTALL_WORK/disk-full" ]; then
        print_disk_refusal "$1"
    else
        print_text "$2"
    fi
}

# Runs a command and ends it once the check says so, which gets the number of the look:
#   run_watched <check> <end> <seconds between looks> <command>...
run_watched() {
    local check=$1 end=$2 beat=$3 pid waited=0
    shift 3
    { "$@" <&3 3<&- & } 3<&0
    pid=$!
    WATCHED=$pid
    while kill -0 "$pid" 2> /dev/null; do
        if "$check" "$waited"; then
            "$end" "$pid" "$beat"
            return 1
        fi
        sleep "$beat"
        waited=$((waited + 1))
    done
    wait "$pid"
}

# Runs a step that fills the disk of this machine's k3s, and ends it before that disk is below its share. What was free
# then is kept in the work folder. In another cluster the step just runs: run_in_disk_room <context> <command>...
run_in_disk_room() {
    local context=$1
    shift
    rm -f "$INSTALL_WORK/disk-full"
    if ! needs_k3s_rights "$context"; then
        "$@"
        return
    fi
    # A command in the background gets no Ctrl+C, so the one who waits for it ends it.
    (
        trap 'stop_process_tree "$WATCHED"; exit 130' INT TERM HUP
        run_watched is_k3s_disk_low end_build 0.2 "$@"
    )
}

# Looks every tenth round whether the disk of k3s is below its share.
is_k3s_disk_low() {
    local free
    [ $(($1 % 10)) -eq 1 ] || return 1
    free=$(read_k3s_room)
    [ -n "$free" ] && [ "$free" -lt "$(read_k3s_share)" ] && printf '%s\n' "$free" > "$INSTALL_WORK/disk-full"
}

end_build() {
    stop_process_tree "$1"
    wait "$1" 2> /dev/null || :
}
