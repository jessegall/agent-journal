# Stops a process with every program it started, the last started first.
stop_process_tree() {
    local child
    for child in $(list_child_processes "$1"); do
        stop_process_tree "$child"
    done
    kill "$1" 2> /dev/null || [ "$(id -u)" -eq 0 ] || end_program_of_root "$1" || :
}

# Ends a program that runs as root for a user who may do so without a password; one that is gone already asks for nothing.
end_program_of_root() {
    ps -p "$1" > /dev/null 2>&1 && sudo -n kill "$1" 2> /dev/null
}

# The numbers of the programs a process started. A small Linux has no pgrep, and there the kernel's own list is read.
list_child_processes() {
    local file line parent
    if command -v pgrep > /dev/null 2>&1; then
        pgrep -P "$1" 2> /dev/null
        return 0
    fi
    for file in /proc/[0-9]*/stat; do
        { read -r line < "$file"; } 2> /dev/null || continue
        # The name of a program stands between brackets and may hold any character; its state and its parent follow.
        parent=${line##*) ? }
        [ "${parent%% *}" != "$1" ] || printf '%s\n' "${line%% *}"
    done
}
