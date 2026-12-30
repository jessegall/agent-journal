# Ends what a command of the journal left running in containers and reads the processor time it uses there, found by the
# records the journal's docker keeps for each command and by the mark it gives the programs. A program without a mark is
# ended only when nothing but an ended command can have started it. Reads end-programs.sh of the same folder.

# The seconds one call to Docker may take.
DOCKER_SECONDS=30
# The seconds an end waits for a Docker that does not say whether something still runs there.
UNKNOWN_SECONDS=90
# The label of a container a command started, with the id of that command.
MARK_LABEL=journal.segment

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
        # Of two commands that end at once each has to see that the other one is over.
        case "$record" in *.over) ;; *) mv -- "$record" "$record.over" && record=$record.over ;; esac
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

# What is read of the programs in a container: the time of the processor they used, or the memory they hold.
MEASURED=time

# Prints how much processor time a command used in containers, in hundredths of a second, or how many kilobytes of memory
# it holds there; 1 when that is not known of each container it reached.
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
    # The record has all of these its command had.
    unset JOURNAL_SEGMENT DOCKER_HOST DOCKER_CONTEXT DOCKER_CONFIG DOCKER_CERT_PATH DOCKER_TLS_VERIFY COMPOSE_FILE \
        COMPOSE_PROJECT_NAME COMPOSE_ENV_FILES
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
    output=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 2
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
    ask_shell "$output" "tell_leftovers $command_id; print_orphans_state $(print_awake_age_of "$record")" "$@"
    case "$(grep '^journal-left=' "$output")" in
        *=yes) return 1 ;;
        *=no)
            grep -q '^journal-orphans=yes' "$output" || return 0
            end_orphans_through_shell "$output" "$command_id" "$@"
            return
            ;;
    esac
    is_container_gone "$output" && return 0
    return 2
}

# Ends what the command left in the container without its mark, with the same outcomes. What another command that still
# runs can have started stays until that one ends.
#   end_orphans_through_shell <file for the output> <command id> <words that open a shell in the container...>
end_orphans_through_shell() {
    local output="$1" command_id="$2" container is_owned=no others
    shift 2
    container=$(print_container "$output" "$command_id" "$@")
    ! printf '%s\n' "$container" | grep -Eq ' [0-9A-Za-z]{26}$' || is_owned=yes
    others=$(print_commands_in "${container%% *}" "$command_id")
    ask_shell "$output" "end_orphans $is_owned $(print_awake_age_of "$record") $others\$(print_shells_here)" "$@"
    case "$(grep '^journal-orphans=' "$output")" in
        *=no) return 0 ;;
        *=yes) return 1 ;;
    esac
    is_container_gone "$output" && return 0
    return 2
}

# Prints the id of the container behind the words that open a shell in it, and behind it the id of the command that
# started the container when an agent did; gone when there is none, and nothing when Docker does not say.
#   print_container <file for the output> <command id> <words that open a shell in the container...>
print_container() {
    local output="$1" word name left position
    shift 2
    left=$#
    # The words before the last exec call the Docker the container is in, and the last word names it.
    position=$(printf '%s\n' "$@" | grep -nx exec | tail -n 1 | cut -d : -f 1)
    while [ "$left" -gt 0 ]; do
        word=$1
        shift
        left=$((left - 1))
        position=$((position - 1))
        [ "$position" -le 0 ] || set -- "$@" "$word"
        name=$word
    done
    case " $* " in
        *' compose '*)
            run_within_limit "$output" "$@" ps -q "$name" < /dev/null || return 0
            [ -s "$output" ] || echo gone
            ;;
        *)
            run_within_limit "$output" "$@" inspect --format "{{.Id}} {{index .Config.Labels \"$MARK_LABEL\"}}" "$name" \
                < /dev/null || ! is_container_gone "$output" || echo gone
            ;;
    esac
    grep -E '^[0-9a-f]{64}( |$)' "$output" | head -n 1
}

# Prints every command but this one that still runs and came to the container, each with the seconds since it came. One
# whose container Docker does not say counts as well.
#   print_commands_in <container id> <command id>
print_commands_in() {
    local other found age
    for other in "${record%/*/*/*}"/*/commands/*.*; do
        case "$other" in *.over | */"$2".*) continue ;; esac
        [ "$(head -n 1 "$other" 2> /dev/null)" = shell ] || continue
        if ! has_same_words "$other" "$record"; then
            ! is_elsewhere "$other" "$record" || continue
            found=$(in_record "$other" - print_container :)
            [ -z "$found" ] || [ "${found%% *}" = "$1" ] || continue
        fi
        age=$(print_age_of "$other")
        other=${other##*/}
        [ -z "$age" ] || printf '%s:%s ' "${other%%.*}" "$age"
    done
}

# Whether two records reach a container with the same words and from the same Docker.
has_same_words() {
    [ "$(sed 1,2d "$1")" = "$(sed 1,2d "$2")" ]
}

# Whether two records name a container each, and not the same one. A word that may be an id, or that is the name of a
# service, says nothing: is_elsewhere <record> <record>
is_elsewhere() {
    local file name first=''
    for file in "$1" "$2"; do
        ! grep -qx -e -T "$file" || return 1
        name=$(tail -n 1 "$file")
        printf '%s\n' "$name" | grep -Eq '[^0-9a-f]' || return 1
        [ "$name" != "$first" ] || return 1
        first=$name
    done
}

# The seconds since the file was written; nothing when it is gone.
print_age_of() {
    local at
    at=$(stat -c %Y "$1" 2> /dev/null || stat -f %m "$1" 2> /dev/null)
    [ -z "$at" ] || printf '%s\n' "$(($(date +%s) - at))"
}

# The same, but not from before this machine last slept: the clock of its containers stood still meanwhile.
print_awake_age_of() {
    local age awake
    age=$(print_age_of "$1")
    awake=$(sysctl -n kern.waketime 2> /dev/null | sed -n 's/^{ sec = \([1-9][0-9]*\),.*/\1/p')
    [ -z "$awake" ] || awake=$(($(date +%s) - awake))
    if [ -n "$awake" ] && [ "$awake" -lt "${age:-0}" ]; then
        age=$awake
    fi
    printf '%s\n' "${age:-0}"
}

# Prints how much the command used in the container, and nothing when that is not known. Nothing of it runs in one that
# is gone.
used_through_shell() {
    local output="$1" command_id="$2"
    shift 2
    ask_shell "$output" "print_used_$MEASURED $command_id" "$@"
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
        printf 'ASKED_AT=%s\n' "$(date +%s)"
        cat "$JOURNAL_BUNDLE/lib/end-programs.sh" "$JOURNAL_BUNDLE/lib/end-orphans.sh" \
            "$JOURNAL_BUNDLE/lib/command-times.sh" "$JOURNAL_BUNDLE/lib/command-memory.sh"
        printf '%s\n' "$call"
    } | run_within_limit "$output" "$@" sh -s
}

# Whether Docker says that nothing can run there any more, as the container ended or is gone.
is_container_gone() {
    grep -Eiq 'no such (container|object|service)|is not running' "$1"
}

# Stops the containers a command ran in the foreground. One it left running on purpose shows that in Docker itself.
#   end_containers <file for the output> <command id> <words of the docker program...>
end_containers() {
    local output="$1" container label left=0
    label="label=$MARK_LABEL=$2"
    shift 2
    run_within_limit "$output" "$@" ps -q --no-trunc --filter "$label" < /dev/null || return 2
    for container in $(grep -E '^[0-9a-f]{64}$' "$output"); do
        run_within_limit "$output" "$@" inspect --format '{{.Config.AttachStdout}}' "$container" < /dev/null || continue
        grep -qx true "$output" || continue
        run_within_limit "$output" "$@" stop --time 3 "$container" < /dev/null || left=1
    done
    return "$left"
}

# Prints how much the containers of a command used, and nothing without one: Docker may still be getting its image.
#   used_by_containers <file for the output> <command id> <words of the docker program...>
used_by_containers() {
    local output="$1" label container used total=
    label="label=$MARK_LABEL=$2"
    shift 2
    run_within_limit "$output" "$@" ps -q --no-trunc --filter "$label" < /dev/null || return 0
    for container in $(grep -E '^[0-9a-f]{64}$' "$output"); do
        call_in_shell "$output" "print_used_${MEASURED}_of_all" "$@" exec -i "$container"
        used=$(sed -n 's/^journal-used=//p' "$output")
        [ -n "$used" ] || return 0
        total=$((${total:-0} + used))
    done
    printf '%s\n' "$total"
}

# Runs a call to Docker with its input, and ends the call when Docker does not answer in time, which is counted in
# tenths of a second waited, as a look at the clock costs as much as a wait. Each wait is a tenth longer than the one
# before it, up to half a second, as each is a program.
#   run_within_limit <file for what it prints> <words...>
run_within_limit() {
    local output="$1" pid waited=0 pause=1
    shift
    exec 6<&0
    "$@" <&6 > "$output" 2>&1 6<&- &
    pid=$!
    exec 6<&-
    while kill -0 "$pid" 2> /dev/null; do
        [ "$waited" -lt "$((DOCKER_SECONDS * 10))" ] || kill -KILL "$pid" 2> /dev/null
        sleep "0.$pause"
        waited=$((waited + pause))
        [ "$pause" -ge 5 ] || pause=$((pause + 1))
    done
    wait "$pid" 2> /dev/null
}
