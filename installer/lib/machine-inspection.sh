# The screen that looks at this machine: the programs, the space and an earlier install.
# Sourced by install.sh through libraries.sh.

# Looking at the requirements runs beside the screen and writes what it finds; the screen shows each as it comes, and
# goes on by itself once all are found. While Docker does not answer, it keeps asking.
inspect_machine() {
    local release=$1 port=$2 results inspector status=0
    results="$(dirname "$(print_location_file)")/install-requirements.json"
    write_findings "$results" '{}'
    inspect_requirements "$results" "$port" > /dev/null 2>&1 &
    inspector=$!
    # The screen stays until Enter once every check is done; Enter before that shows it again.
    while :; do
        run_one_screen "$release/installer/menus/install-requirements.json" "$results" < /dev/tty > /dev/null 2> /dev/tty || {
            status=$?
            break
        }
        [ "$(HOME=/dev/null jq -r '.checked // ""' "$results")" = yes ] && break
    done
    kill "$inspector" 2> /dev/null
    rm -f -- "$results"
    return "$status"
}

# Each check in turn: running while it is looked at, then done or failed with what was found; those after it wait.
inspect_requirements() {
    local results=$1 port=$2 found
    found=$(HOME=/dev/null jq -n --arg waiting "$(print_text menu.requirement_waiting)" \
        '[("docker", "docker_running", "version", "address", "space", "earlier")
        | {("found_" + .): $waiting, ("state_" + .): "waiting"}] | add')
    write_findings "$results" "$found"
    until command -v docker > /dev/null 2>&1; do
        found=$(with_finding "$found" docker failed "$(print_text menu.requirement_not_installed)")
        write_findings "$results" "$found"
        sleep 2
    done
    found=$(with_finding "$found" docker done "$(print_text menu.requirement_installed)")
    found=$(with_finding "$found" docker_running running "$(print_text menu.requirement_checking)")
    write_findings "$results" "$found"
    until docker info --format '{{.ServerVersion}}' > /dev/null 2>&1; do
        found=$(with_finding "$found" docker_running running "$(print_text menu.waiting_for_docker)")
        write_findings "$results" "$found"
        sleep 2
    done
    found=$(with_finding "$found" docker_running done "$(print_text menu.requirement_yes)")
    found=$(mark_requirement_running "$results" "$found" version)
    found=$(write_requirement_result "$results" "$found" version "$(check_version)")
    found=$(mark_requirement_running "$results" "$found" address)
    found=$(write_requirement_result "$results" "$found" address "$(check_address "$port")")
    found=$(mark_requirement_running "$results" "$found" space)
    found=$(write_requirement_result "$results" "$found" space "$(check_space)")
    found=$(mark_requirement_running "$results" "$found" earlier)
    found=$(write_requirement_result "$results" "$found" earlier "$(check_earlier_install)")
    mkdir -p "$INSTALL_WORK" && find_cluster > "$INSTALL_WORK/cluster" || :
    write_findings "$results" "$(printf '%s\n' "$found" | HOME=/dev/null jq -c '. + {checked: "yes"}')"
}

# Marks one check as running before it is looked at, and prints the findings with it.
mark_requirement_running() {
    local found
    found=$(with_finding "$2" "$3" running "$(print_text menu.requirement_checking)")
    write_findings "$1" "$found"
    printf '%s\n' "$found"
}

# Writes one check's result, which is its state and its words with a space between them, and prints the findings with it.
write_requirement_result() {
    local found
    found=$(with_finding "$2" "$3" "${4%% *}" "${4#* }")
    write_findings "$1" "$found"
    printf '%s\n' "$found"
}

# The result of a check: done or failed, and the words the screen shows.
print_result() {
    local state=$1
    shift
    printf '%s %s\n' "$state" "$(print_text "$@")"
}

# Whether this Docker can run the journal: it needs Compose.
check_version() {
    if docker compose version > /dev/null 2>&1; then
        print_result done menu.requirement_supported
    else
        print_result failed menu.requirement_not_supported
    fi
}

# Whether a journal was installed in the default folder before.
check_earlier_install() {
    if is_journal_folder "$HOME/agent-journal"; then
        print_result done menu.requirement_found
    else
        print_result done menu.requirement_none
    fi
}

# The operating system and processor, and whether Linux runs inside Windows.
system_name() {
    local name
    name="$(uname -s), $(uname -m)"
    if grep -qi microsoft /proc/version 2> /dev/null; then
        name=$(print_text menu.wsl_name name "$name")
    fi
    printf '%s\n' "$name"
}

with_finding() {
    printf '%s\n' "$1" | HOME=/dev/null jq -c --arg name "$2" --arg state "$3" --arg value "$4" '.["found_" + $name] = $value | .["state_" + $name] = $state'
}

# The free space of the disk with the user's home folder, where the journal goes unless they choose otherwise.
check_space() {
    local available space
    available=$(df -Pk "$HOME" | available_kilobytes)
    [ -n "$available" ] || { print_result done menu.requirement_space_unknown; return 0; }
    space=$((available / 1048576))
    if [ "$space" -lt 10 ]; then
        print_result failed menu.requirement_little_space space "$space"
    else
        print_result done menu.requirement_space space "$space"
    fi
}

# The kilobytes left on the disk that df -P wrote on standard input, below its header.
available_kilobytes() {
    local disk blocks used available rest
    read -r disk || return 0
    read -r disk blocks used available rest || [ -n "$disk" ] || return 0
    printf '%s\n' "$available"
}

# Whether the journal can answer at the port: one that an earlier journal in the default folder holds comes free when that
# journal is replaced.
check_address() {
    if ! is_port_taken "$1"; then
        print_result done menu.requirement_free
    elif is_port_taken_by_others "$1" "$HOME/agent-journal"; then
        print_result failed menu.requirement_in_use
    else
        print_result done menu.requirement_earlier_journal
    fi
}

# What was found is written whole: beside the file, then moved over it.
write_findings() {
    printf '%s\n' "$2" > "$1.new" && mv "$1.new" "$1"
}
