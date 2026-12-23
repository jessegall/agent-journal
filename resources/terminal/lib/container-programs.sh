# Ends what a command of the journal left running in containers, found by the records the journal's docker keeps for
# each command and by the mark it gives the programs. A program without a mark of the journal is never touched. Reads
# end-programs.sh of the same folder.

# The seconds one call to Docker may take.
DOCKER_SECONDS=30
# The seconds an end waits for a Docker that does not say whether something still runs there.
UNKNOWN_SECONDS=90

# Ends all a command left running, here and in containers, and comes back once nothing of it runs any more. When Docker
# does not say so for long it comes back too; the record of the container stays for the next look.
#   end_until_gone <folder of the records> <command id>
end_until_gone() {
    local here there latest
    latest=$(($(date +%s) + UNKNOWN_SECONDS))
    while :; do
        end_leftovers "$2"
        here=$?
        end_in_containers "$1" "$2"
        there=$?
        case "$here$there" in
            00) return 0 ;;
            02) [ "$(date +%s)" -lt "$latest" ] || return 0 ;;
        esac
        sleep 5
    done
}

# Ends what a command runs in containers: 0 once nothing of it runs there, 1 when something still does, and 2 when
# Docker did not say. The record of a container goes once nothing of the command runs in it.
#   end_in_containers <folder of the records> <command id>
end_in_containers() {
    local record status outcome=0
    for record in "$1/$2".*; do
        [ -f "$record" ] || continue
        end_in_record "$record" "$2"
        status=$?
        case "$status" in
            0) rm -f -- "$record" ;;
            1) outcome=1 ;;
            *) [ "$outcome" -eq 1 ] || outcome=2 ;;
        esac
    done
    return "$outcome"
}

# A subshell, as a record brings the folder and the names of the Docker its command used.
end_in_record() (
    record=$1
    command_id=$2
    unset JOURNAL_SEGMENT
    {
        IFS= read -r way
        IFS= read -r folder
        while IFS= read -r line && [ "$line" != -- ]; do
            export "${line?}"
        done
        set --
        while IFS= read -r line; do
            set -- "$@" "$line"
        done
    } < "$record"
    [ "$#" -gt 0 ] || return 0
    cd "$folder" 2> /dev/null || cd /
    answer=$(mktemp) || return 2
    trap 'rm -f "$answer"' EXIT
    case "$way" in
        shell) end_through_shell "$answer" "$command_id" "$@" ;;
        containers) end_containers "$answer" "$command_id" "$@" ;;
    esac
)

# Runs the library in the container itself, which needs no ps there.
#   end_through_shell <file for the answer> <command id> <words that open a shell in the container...>
end_through_shell() {
    local answer="$1" command_id="$2" word left
    shift 2
    ask_shell "$answer" "$command_id" "$@"
    if ! grep -q '^journal-left=' "$answer" && ! is_container_gone "$answer"; then
        # A Docker that gives nobody every right still lets the user of the container end its own programs.
        left=$#
        while [ "$left" -gt 0 ]; do
            word=$1
            shift
            left=$((left - 1))
            [ "$word" = --privileged ] || set -- "$@" "$word"
        done
        ask_shell "$answer" "$command_id" "$@"
    fi
    case "$(grep '^journal-left=' "$answer")" in
        *=no) return 0 ;;
        *=yes) return 1 ;;
    esac
    is_container_gone "$answer" && return 0
    return 2
}

ask_shell() {
    local answer="$1" command_id="$2"
    shift 2
    {
        cat "$JOURNAL_BUNDLE/lib/end-programs.sh"
        printf 'tell_leftovers %s\n' "$command_id"
    } | run_for_a_while "$answer" "$@" sh -s
}

# Whether Docker says that nothing can run there any more, as the container ended or is gone.
is_container_gone() {
    grep -Eiq 'no such container|is not running|no such service' "$1"
}

# Stops the containers a command ran in the foreground. One it left running on purpose shows that in Docker itself.
#   end_containers <file for the answer> <command id> <words of the docker program...>
end_containers() {
    local answer="$1" container label left=0
    label="label=journal.segment=$2"
    shift 2
    run_for_a_while "$answer" "$@" ps -q --no-trunc --filter "$label" < /dev/null || return 2
    for container in $(grep -E '^[0-9a-f]{64}$' "$answer"); do
        run_for_a_while "$answer" "$@" inspect --format '{{.Config.AttachStdout}}' "$container" < /dev/null || continue
        grep -qx true "$answer" || continue
        run_for_a_while "$answer" "$@" stop --time 3 "$container" < /dev/null || left=1
    done
    return "$left"
}

# Runs a call to Docker with its input, and ends the call when Docker does not answer in time.
#   run_for_a_while <file for what it prints> <words...>
run_for_a_while() {
    local answer="$1" pid latest
    shift
    latest=$(($(date +%s) + DOCKER_SECONDS))
    exec 6<&0
    "$@" <&6 > "$answer" 2>&1 6<&- &
    pid=$!
    exec 6<&-
    while kill -0 "$pid" 2> /dev/null; do
        [ "$(date +%s)" -lt "$latest" ] || kill -KILL "$pid" 2> /dev/null
        sleep 0.1
    done
    wait "$pid" 2> /dev/null
}
