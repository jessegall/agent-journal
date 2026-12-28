# Records and checks the identity of a Journal process before a window or worker signals it.

machine_process_birth() {
    local pid=$1 facts
    if [ -r "/proc/$pid/stat" ]; then
        IFS= read -r facts < "/proc/$pid/stat" || return 1
        facts=${facts##*) }
        set -- $facts
        [ "$#" -ge 20 ] && [ "$1" != Z ] || return 1
        shift 19
        printf '%s\n' "$1"
    else
        ps -p "$pid" -o lstart= 2> /dev/null
    fi
}

note_machine_process() {
    local file=$1 pid=$2 started
    started=$(machine_process_birth "$pid") || return 1
    [ -n "$started" ] || return 1
    printf '%s\n%s\n' "$pid" "$started" > "$file.next" && mv -f "$file.next" "$file"
}

# Removes the folder of a lock whose program was cut off before it wrote its number there: nobody holds it, and nobody
# would ever free it. A new one is left alone, as its program writes that number within moments.
remove_unowned_lock() {
    [ -d "$1" ] && [ ! -s "$1/pid" ] || return 0
    find "$1" -maxdepth 0 -mmin +1 -exec rm -rf {} + 2> /dev/null || :
}

machine_process_pid() {
    local file=$1 pid started actual
    [ -s "$file" ] || return 1
    pid=$(sed -n 1p "$file")
    started=$(sed -n 2p "$file")
    case "$pid" in '' | 0 | 1 | *[!0-9]*) return 1 ;; esac
    actual=$(machine_process_birth "$pid") || return 1
    [ -n "$actual" ] && [ "$actual" = "$started" ] || return 1
    kill -0 "$pid" 2> /dev/null && printf '%s\n' "$pid"
}

signal_machine_process() {
    local pid
    pid=$(machine_process_pid "$1") || return 1
    kill "-$2" "$pid" 2> /dev/null
}

# Requires a recent report before the launcher runs another tool.
await_machine_report() {
    local state=$1 run=$2 limit=$3 end now checked
    end=$(($(date +%s) + limit))
    while [ ! -e "$run/stop" ]; do
        now=$(date +%s)
        checked=$(cat "$state/checked-at" 2> /dev/null) || checked=''
        case "$checked" in
            '' | *[!0-9]*) ;;
            *) [ "$((now - checked))" -gt 20 ] || return 0 ;;
        esac
        [ "$now" -lt "$end" ] || return 1
        sleep 1
    done
    return 1
}
