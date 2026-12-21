# Stops a process with every program it started, the last started first.
stop_process_tree() {
    local child
    for child in $(pgrep -P "$1" 2> /dev/null); do
        stop_process_tree "$child"
    done
    kill "$1" 2> /dev/null || :
}
