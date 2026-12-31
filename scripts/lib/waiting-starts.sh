# Starts the agents of closed terminals that wait for this machine, once the journal that runs here left its signal. It
# asks the journal nothing while there is none. The programs that source it bring sha256_of and read_installation_setting:
#   . scripts/lib/waiting-starts.sh

# The seconds before it looks again at a signal that is still there.
STARTS_RETRY_SECONDS=60

# The digest of this machine's name at the journal's own address, worked out once.
STARTS_MARK=

# take_waiting_starts <folder of the journal>
take_waiting_starts() {
    local data address here signal ready now last client
    data="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    [ -s "$data/machine-mark" ] || return 0
    address="localhost:$(read_installation_setting "$1" APP_PORT 54700)"
    [ -n "$STARTS_MARK" ] || STARTS_MARK=$(print_starts_mark "$data/machine-mark" "$address")
    # Says this machine is there to start agents, for the journal's button that goes on without a terminal.
    here="$1/storage/installation/starts-service"
    [ -d "$here" ] || mkdir -p "$here"
    printf '\n' > "$here/$STARTS_MARK"
    signal="$1/storage/installation/requests/starts-wanted/$STARTS_MARK"
    [ -f "$signal" ] || return 0
    ready=$(cat "$signal")
    case "$ready" in '' | *[!0-9]*) return 0 ;; esac
    now=$(date +%s)
    last=$(cat "$data/starts-looked" 2> /dev/null) || last=0
    [ "$now" -ge "$ready" ] && [ "$((now - ${last:-0}))" -ge "$STARTS_RETRY_SECONDS" ] || return 0
    printf '%s\n' "$now" > "$data/starts-looked"
    client=$(print_starts_client "$data" "$address") || return 0
    sh "$client/take-starts.sh" < /dev/null > /dev/null 2>&1 &
}

# The digest the journal keeps of this machine, whose terminals name it by its secret and the address of the journal:
# print_starts_mark <file of the secret> <address>
print_starts_mark() {
    local name
    name=$(printf '%s %s' "$(tr -d '\n' < "$1")" "$2" | sha256_of | cut -c1-32)
    printf '%s' "$name" | sha256_of
}

# The newest terminal files the journal sent this machine, or else the ones installed on it; fails without either:
# print_starts_client <data folder> <address>
print_starts_client() {
    local clients client
    clients="$1/journals/$(printf 'http://%s' "$2" | tr -c 'A-Za-z0-9' '-')"
    [ -s "$clients/current" ] || clients=$1
    [ -s "$clients/current" ] || return 1
    read -r client < "$clients/current"
    [ -f "$clients/$client/take-starts.sh" ] || return 1
    printf '%s\n' "$clients/$client"
}
