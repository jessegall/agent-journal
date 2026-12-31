#!/bin/sh
# Counts the programs the waiting script beside an agent starts in a minute while nothing changes, on a clock of its own,
# with a journal that has nothing new. Prints one line for each state, as WorkReadings.php reads them:
#   count-waiter.sh <checkout> <empty folder> [rest|work]
set -eu

# The first minute also starts the waiter itself, so it is left out.
FROM=1060
UNTIL=1180
MINUTES=2

HERE=$(cd "$(dirname "$0")" && pwd)

main() {
    local checkout=$1 state
    for state in ${3:-rest work}; do
        count_waiter "$checkout" "$2/$state" "$state"
    done
}

# Lets the waiter wait for some minutes of that clock: count_waiter <checkout> <folder> <rest or work>
count_waiter() {
    local folder=$2 chat="$2/chats/chat" driver
    mkdir -p "$folder/programs" "$folder/project" "$chat/processes" "$chat/commands"
    write_client "$1" "$folder/client"
    echo 1000 > "$folder/clock"
    : > "$folder/started"
    printf 'http://journal.invalid\n' > "$folder/origin"
    write_programs "$folder"
    [ "$3" = rest ] || write_processes "$chat" "$$"
    # The waiter goes on for as long as its driver runs.
    sleep 60 2> /dev/null &
    driver=$!
    (
        export HOME="$folder" JOURNAL_ORIGIN_FILE="$folder/origin" JOURNAL_TOKEN=token JOURNAL_HEADLESS=''
        export TRIAL="$folder" DRIVER="$driver" FROM UNTIL REAL_PATH="$PATH" PATH="$folder/programs:$PATH"
        exec sh "$folder/client/wait-for-work.sh" codex "$chat" "$folder/project" "$driver"
    ) > /dev/null 2> "$folder/errors" || :
    print_count "$folder" "$3"
}

# The files of a client on the machine of a user, as the list names them: write_client <checkout> <folder>
write_client() {
    local name source
    while IFS='	' read -r name source; do
        [ -n "$source" ] && [ -f "$1/$source" ] || continue
        case "$name" in */*) mkdir -p "$2/${name%/*}" ;; *) mkdir -p "$2" ;; esac
        cp "$1/$source" "$2/$name"
    done < "$1/installer/client-files.txt"
}

# This script itself stands in for two processes that go on: write_processes <chat folder> <process id>
write_processes() {
    local id
    for id in 01aaaaaaaaaaaaaaaaaaaaaaaa 01bbbbbbbbbbbbbbbbbbbbbbbb; do
        printf '%s\n' "$2" > "$1/processes/$id.log.pid"
        : > "$1/commands/$id"
    done
}

# A stand-in for each program, which notes its start before the real one runs: write_programs <folder>
write_programs() {
    local name real
    for name in basename cat cksum cmp comm cp cut df dirname docker du env find getconf git grep head hostname id \
        ln ls mkdir mktemp mv od paste perl ps rm rmdir sed sha256sum shasum sort stat sysctl tail touch tr uname uniq \
        wc xargs; do
        real=$(command -v "$name") || continue
        case "$real" in /*) ;; *) continue ;; esac
        write_program "$1" "$name" "exec '$real' \"\$@\""
    done
    # Neither Docker nor the programs of this machine have a part in the trial.
    write_program "$1" docker 'exit 1'
    write_program "$1" date 'echo "$now"'
    # A short real rest keeps a loop that waits for something from going round without end.
    write_program "$1" sleep 'echo "$((now + ${1%%.*}))" > "$TRIAL/clock"; PATH=$REAL_PATH sleep 0.1'
    write_program "$1" jq 'exec env PATH="$REAL_PATH" jq "$@"'
    write_program "$1" curl "exec sh '$HERE/idle-journal.sh' \"\$@\""
    chmod 0755 "$1"/programs/*
}

# write_program <folder> <name> <what it does>
write_program() {
    printf '#!/bin/sh\nread -r now < "$TRIAL/clock"\necho "$now %s" >> "$TRIAL/started"\n%s\n' "$2" "$3" \
        > "$1/programs/$2"
}

# Prints how many programs a minute started, and which on the error output. It fails for a waiter that never asked for
# work or stopped by itself: print_count <folder> <rest or work>
print_count() {
    local second name count=0 names='' asked=no now
    read -r now < "$1/clock"
    while read -r second name; do
        [ "$second" -ge "$FROM" ] && [ "$second" -lt "$UNTIL" ] || continue
        count=$((count + 1))
        names="$names $name"
        [ "$name" != curl ] || asked=yes
    done < "$1/started"
    if [ "$asked" = no ] || [ "$now" -lt "$UNTIL" ]; then
        printf 'The waiter stopped at second %s.\n' "$now" >&2
        cat "$1/errors" >&2
        return 1
    fi
    printf '%s\n' "$2:$names" >&2
    printf 'programs a waiter starts in a minute at %s=%s\n' "$2" "$(((count + MINUTES - 1) / MINUTES))"
}

main "$@"
