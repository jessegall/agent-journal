# Starts the agents of closed terminals that wait for this machine, once the journal that runs here left its signal. It
# asks the journal nothing while there is none:
#   . scripts/lib/waiting-starts.sh

# The seconds before it looks again at a signal that is still there.
STARTS_RETRY_SECONDS=60

# take_waiting_starts <folder of the journal>
take_waiting_starts() {
    local data mark here signal ready now last client
    data="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    [ -s "$data/machine-mark" ] && [ -s "$data/current" ] || return 0
    mark=$(tr -d '\n' < "$data/machine-mark" | sha256_of)
    # Says this machine is there to start agents, for the journal's button that goes on without a terminal.
    here="$1/storage/installation/starts-service"
    [ -d "$here" ] || mkdir -p "$here"
    printf '\n' > "$here/$mark"
    signal="$1/storage/installation/starts-wanted/$mark"
    [ -f "$signal" ] || return 0
    ready=$(cat "$signal")
    case "$ready" in '' | *[!0-9]*) return 0 ;; esac
    now=$(date +%s)
    last=$(cat "$data/starts-looked" 2> /dev/null) || last=0
    [ "$now" -ge "$ready" ] && [ "$((now - ${last:-0}))" -ge "$STARTS_RETRY_SECONDS" ] || return 0
    printf '%s\n' "$now" > "$data/starts-looked"
    client="$data/$(cat "$data/current")"
    [ -f "$client/take-starts.sh" ] || return 0
    sh "$client/take-starts.sh" < /dev/null > /dev/null 2>&1 &
}
