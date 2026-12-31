# Stops unused containers labelled for these chats and ends processes left by finished commands.
# Reports the Docker Compose projects running from agents' copies.

# The minutes between two looks at what runs in the containers, as each look starts a shell in every one.
LOOK_MINUTES=5
# More seconds than any container runs: what was left there counts however old it is.
ALL_SECONDS=999999999
# The label with the name of the machine a container was started from.
MACHINE_LABEL=journal.machine
# The name of a container for tests.
TEST_NAME='(^|[^a-z])tests?([^a-z]|$)'
# What Docker prints of a container.
CONTAINER_LINE='{{.State}}|{{.ID}}|{{.Names}}|{{.Label "journal.folder"}}|{{.Label "journal.chat"}}'

# sweep_containers <folder of the chats> <origin>
sweep_containers() {
    local all run left
    command -v docker > /dev/null 2>&1 || return 0
    all=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 0
    [ "$look_at_containers" = no ] || : > "$1/.containers-empty"
    print_containers "$all" label=journal.chat || {
        rm -f -- "$all" "$1/.containers-empty"
        return 0
    }
    if [ -s "$all" ] && [ -f "$1/.containers-empty" ]; then
        rm -f -- "$1/.containers-empty"
    fi
    clear_unused_containers "$1" "$2" "$(print_left_containers "$1" < "$all")"
    if [ "$look_at_containers" = yes ]; then
        if [ -s "$all" ]; then
            end_left_in_containers "$1" "$all" | while read -r run left; do
                request_journal "$2" "sweptRun=$run&left=$(printf '%s' "$left" | tr ' ' +)" > /dev/null
            done
        fi
        send_compose_projects "$2" "$all"
        remove_left_networks "$all"
        : > "$1/.containers-checked"
    fi
    rm -f -- "$all"
}

# Prints the containers with the label in the file: print_containers <file> <filter of docker>
print_containers() {
    run_within_limit "$1" docker ps --all --no-trunc --filter "$2" --format "$CONTAINER_LINE" < /dev/null
}

# Ends in each container that runs what no command that runs can have started there, and prints for each the run of the
# agent and behind it <container>|<minutes>:<name>.
#   end_left_in_containers <folder of the chats> <file with the containers>
end_left_in_containers() {
    local state id name folder chat commands read_at others output
    output=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 0
    read_at=$(date +%s)
    commands=$(print_commands_by_container "$1")
    while IFS='|' read -r state id name folder chat; do
        case "$state:$chat" in "running:$1"/*) ;; *) continue ;; esac
        # The main program of one that runs in the foreground is a command itself.
        run_within_limit "$output" docker inspect --format '{{.Config.AttachStdout}}' "$id" < /dev/null || continue
        grep -qx false "$output" || continue
        # What started after the commands were read stays for the next look.
        others="sweep:$(($(date +%s) - read_at)) $(print_commands_of "$commands" "$id")"
        ask_shell "$output" "end_orphans yes $ALL_SECONDS $others\$(print_shells_here)" \
            docker exec -i --privileged -u 0 "$id"
        sed -n "s/^journal-swept=/${chat##*/} $name|/p" "$output"
    done < "$2"
    rm -f -- "$output"
}

# Every command that came to a container and still runs, behind the id of that container, or unknown when Docker does not
# say it: <container id> <command id>:<seconds since it came>
#   print_commands_by_container <folder of the chats>
print_commands_by_container() {
    local record found age name
    for record in "$1"/*/commands/*.*; do
        case "$record" in *.over) continue ;; esac
        [ "$(head -n 1 "$record" 2> /dev/null)" = shell ] || continue
        found=$(in_record "$record" - print_container :)
        [ "$found" != gone ] || continue
        found=${found%% *}
        age=$(print_age_of "$record")
        name=${record##*/}
        [ -z "$age" ] || printf '%s %s:%s\n' "${found:-unknown}" "${name%%.*}" "$age"
    done
}

# The commands that came to this container, and those of which that is not known.
#   print_commands_of <commands by container> <container id>
print_commands_of() {
    local container command
    while read -r container command; do
        case "$container" in "$2" | unknown) printf '%s ' "$command" ;; esac
    done << LINES
$1
LINES
}

# Those that still run, or whose copy of the project is gone: the run that started each, what it needs, its id and name.
#   print_left_containers <folder of the chats> < <lines of docker>
print_left_containers() {
    local state id name folder chat
    while IFS='|' read -r state id name folder chat; do
        case "$chat" in "$1"/*) ;; *) continue ;; esac
        if is_copy_gone "$folder"; then
            state=removed
        else
            case "$state" in running | paused | restarting) state=stopped ;; *) continue ;; esac
        fi
        printf '%s %s %s %s\n' "${chat##*/}" "$state" "$id" "$name"
    done
}

# Whether the folder was an agent's copy that is now gone.
is_copy_gone() {
    case "$1" in "$COPIES/"*) [ ! -d "$1" ] ;; *) return 1 ;; esac
}

# Clears the containers of each agent that is over for the journal, and stops those of one that rests for a while: all
# of an agent whose work ends with a report, and the test containers of one a user comes back to.
#   clear_unused_containers <folder of the chats> <origin> <lines of print_left_containers>
clear_unused_containers() {
    local reply run commands
    [ -n "$3" ] || return 0
    reply=$(request_journal "$2" "runs=$(printf '%s\n' "$3" | cut -d ' ' -f 1 | sort -u | paste -sd, -)")
    for run in $(print_answer ended "$reply"); do
        clear_containers "$2" "$run" "$(print_containers_of "$run" "$3")"
    done
    [ -n "$(print_answer idle "$reply")$(print_answer idleTests "$reply")" ] || return 0
    commands=$(print_commands_by_container "$1")
    for run in $(print_answer idle "$reply"); do
        clear_containers "$2" "$run" "$(print_unused_containers "$run" "$3" "$commands" .)"
    done
    for run in $(print_answer idleTests "$reply"); do
        clear_containers "$2" "$run" "$(print_unused_containers "$run" "$3" "$commands" "$TEST_NAME")"
    done
}

# What each container of the run needs, its id and name: print_containers_of <run> <lines of print_left_containers>
print_containers_of() {
    local run rest
    while read -r run rest; do
        [ "$run" != "$1" ] || printf '%s\n' "$rest"
    done << LINES
$2
LINES
}

# The containers of a run that still run, that no command of anybody uses and whose name holds the pattern.
#   print_unused_containers <run> <lines of print_left_containers> <commands by container> <pattern>
print_unused_containers() {
    local state id name
    print_containers_of "$1" "$2" | while read -r state id name; do
        [ "$state" = stopped ] && [ -z "$(print_commands_of "$3" "$id")" ] || continue
        ! printf '%s\n' "$name" | LC_ALL=C grep -Eq "$4" || printf '%s %s %s\n' "$state" "$id" "$name"
    done
}

# Stops or removes the containers of one run and sends their names.
#   clear_containers <origin> <run> <lines of what each needs, its id and its name>
clear_containers() {
    local output state id name stopped='' removed=''
    is_part_id "$2" && [ -n "$3" ] || return 0
    output=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 0
    while read -r state id name; do
        if [ "$state" = removed ]; then
            remove_container "$output" "$id" && removed="$removed,$name"
        else
            run_within_limit "$output" docker stop --time 3 "$id" < /dev/null && stopped="$stopped,$name"
        fi
    done << LINES
$3
LINES
    rm -f -- "$output"
    [ -z "$stopped$removed" ] ||
        request_journal "$1" "run=$2&stopped=${stopped#,}&removed=${removed#,}" > /dev/null
}

# Removes the container with its volumes that have no name, and its image when that has no name either, as after a new
# build: nobody can start that one again. Docker keeps an image another container uses.
#   remove_container <file for the output> <id>
remove_container() {
    local image=''
    ! run_within_limit "$1" docker inspect --format '{{.Image}}' "$2" < /dev/null || read -r image < "$1" || :
    run_within_limit "$1" docker rm --force --volumes "$2" < /dev/null || return 1
    ! has_no_name "$1" "$image" || run_within_limit "$1" docker image rm "$image" < /dev/null
    return 0
}

# has_no_name <file for the output> <id of an image>
has_no_name() {
    [ -n "$2" ] || return 1
    local names
    run_within_limit "$1" docker image inspect --format '{{len .RepoTags}} {{len .RepoDigests}}' "$2" < /dev/null &&
        read -r names < "$1" && [ "$names" = '0 0' ]
}

# Removes the networks that were made in the copy of an agent that is gone. Docker keeps one a container uses.
#   remove_left_networks <file for the output>
remove_left_networks() {
    local id folder
    run_within_limit "$1" docker network ls --no-trunc --filter label=journal.folder \
        --format '{{.ID}}|{{.Label "journal.folder"}}' < /dev/null || return 0
    [ -s "$1" ] || return 0
    while IFS='|' read -r id folder; do
        case "$folder" in "$COPIES/"*) folder=${folder#"$COPIES/"} ;; *) continue ;; esac
        [ -d "$COPIES/${folder%%/*}" ] || run_within_limit /dev/null docker network rm "$id" < /dev/null
    done << LINES
$(cat "$1")
LINES
}

# Sends the projects of Docker Compose that run from the copy of an agent. The journal notifies the agent of one nobody
# uses; it is never stopped here.
#   send_compose_projects <origin> <file for the output>
send_compose_projects() {
    local projects
    run_within_limit "$2" docker ps --filter label=com.docker.compose.project --format \
        '{{.Label "com.docker.compose.project"}}|{{.Label "com.docker.compose.project.working_dir"}}' < /dev/null ||
        return 0
    [ -s "$2" ] || return 0
    projects=$(print_compose_projects < "$2" | sort -u | paste -sd, -)
    [ -z "$projects" ] || request_journal "$1" "projects=$projects" > /dev/null
}

# Each project whose folder lies in the copy of an agent, behind the branch of that copy.
#   print_compose_projects < <lines of docker>
print_compose_projects() {
    local name folder
    while IFS='|' read -r name folder; do
        case "$folder" in "$COPIES/journal-"*) ;; *) continue ;; esac
        folder=${folder#"$COPIES/journal-"}
        printf 'journal/%s:%s\n' "${folder%%/*}" "$name"
    done
}
