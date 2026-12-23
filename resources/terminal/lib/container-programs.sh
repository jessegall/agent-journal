# Ends what a command of the journal left running in containers and reads the processor time it uses there, found by the
# records the journal's docker keeps for each command and by the mark it gives the programs. A program without a mark of
# the journal is never touched. Reads end-programs.sh of the same folder.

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
        in_record "$record" "$2" end_through_shell end_containers
        status=$?
        case "$status" in
            0) rm -f -- "$record" ;;
            1) outcome=1 ;;
            *) [ "$outcome" -eq 1 ] || outcome=2 ;;
        esac
    done
    return "$outcome"
}

# Prints how much processor time a command used in containers, in hundredths of a second; 1 when that is not known of
# each container it reached.
#   used_in_containers <folder of the records> <command id>
used_in_containers() {
    local record used total=0
    for record in "$1/$2".*; do
        [ -f "$record" ] || continue
        used=$(in_record "$record" "$2" used_through_shell used_by_containers)
        [ -n "$used" ] || return 1
        total=$((total + used))
    done
    printf '%s\n' "$total"
}

# Calls one of the functions with a file for the output, the command id and the words of the record. A subshell, as a
# record brings the folder and the names of the Docker its command used.
#   in_record <record> <command id> <function for a shell in a container> <function for the containers it ran>
in_record() (
    record=$1
    command_id=$2
    through_shell=$3
    of_containers=$4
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
    output=$(mktemp) || return 2
    trap 'rm -f "$output"' EXIT
    case "$way" in
        shell) "$through_shell" "$output" "$command_id" "$@" ;;
        containers) "$of_containers" "$output" "$command_id" "$@" ;;
    esac
)

# Runs the library in the container itself, which needs no ps there.
#   end_through_shell <file for the output> <command id> <words that open a shell in the container...>
end_through_shell() {
    local output="$1" command_id="$2"
    shift 2
    ask_shell "$output" "tell_leftovers $command_id" "$@"
    case "$(grep '^journal-left=' "$output")" in
        *=no) return 0 ;;
        *=yes) return 1 ;;
    esac
    is_container_gone "$output" && return 0
    return 2
}

# Prints how much the command used in the container, and nothing when that is not known. Nothing of it runs in one that
# is gone.
used_through_shell() {
    local output="$1" command_id="$2"
    shift 2
    ask_shell "$output" "print_used_time $command_id" "$@"
    if is_container_gone "$output"; then
        echo 0
    else
        sed -n 's/^journal-used=//p' "$output"
    fi
}

# Has a shell in the container tell something: ask_shell <file for the output> <what it calls> <words that open it...>
ask_shell() {
    local output="$1" call="$2" word left
    shift 2
    call_in_shell "$output" "$call" "$@"
    if grep -q '^journal-' "$output" || is_container_gone "$output"; then
        return 0
    fi
    # A Docker that gives nobody every right still lets the user of the container end its own programs.
    left=$#
    while [ "$left" -gt 0 ]; do
        word=$1
        shift
        left=$((left - 1))
        [ "$word" = --privileged ] || set -- "$@" "$word"
    done
    call_in_shell "$output" "$call" "$@"
}

call_in_shell() {
    local output="$1" call="$2"
    shift 2
    {
        cat "$JOURNAL_BUNDLE/lib/end-programs.sh" "$JOURNAL_BUNDLE/lib/command-times.sh"
        printf '%s\n' "$call"
    } | run_for_a_while "$output" "$@" sh -s
}

# Whether Docker says that nothing can run there any more, as the container ended or is gone.
is_container_gone() {
    grep -Eiq 'no such container|is not running|no such service' "$1"
}

# Stops the containers a command ran in the foreground. One it left running on purpose shows that in Docker itself.
#   end_containers <file for the output> <command id> <words of the docker program...>
end_containers() {
    local output="$1" container label left=0
    label="label=journal.segment=$2"
    shift 2
    run_for_a_while "$output" "$@" ps -q --no-trunc --filter "$label" < /dev/null || return 2
    for container in $(grep -E '^[0-9a-f]{64}$' "$output"); do
        run_for_a_while "$output" "$@" inspect --format '{{.Config.AttachStdout}}' "$container" < /dev/null || continue
        grep -qx true "$output" || continue
        run_for_a_while "$output" "$@" stop --time 3 "$container" < /dev/null || left=1
    done
    return "$left"
}

# Prints how much the containers of a command used, and nothing without one: Docker may still be getting its image.
#   used_by_containers <file for the output> <command id> <words of the docker program...>
used_by_containers() {
    local output="$1" label container used total=
    label="label=journal.segment=$2"
    shift 2
    run_for_a_while "$output" "$@" ps -q --no-trunc --filter "$label" < /dev/null || return 0
    for container in $(grep -E '^[0-9a-f]{64}$' "$output"); do
        call_in_shell "$output" print_used_time_of_all "$@" exec -i "$container"
        used=$(sed -n 's/^journal-used=//p' "$output")
        [ -n "$used" ] || return 0
        total=$((${total:-0} + used))
    done
    printf '%s\n' "$total"
}

# Runs a call to Docker with its input, and ends the call when Docker does not answer in time.
#   run_for_a_while <file for what it prints> <words...>
run_for_a_while() {
    local output="$1" pid latest
    shift
    latest=$(($(date +%s) + DOCKER_SECONDS))
    exec 6<&0
    "$@" <&6 > "$output" 2>&1 6<&- &
    pid=$!
    exec 6<&-
    while kill -0 "$pid" 2> /dev/null; do
        [ "$(date +%s)" -lt "$latest" ] || kill -KILL "$pid" 2> /dev/null
        sleep 0.1
    done
    wait "$pid" 2> /dev/null
}
