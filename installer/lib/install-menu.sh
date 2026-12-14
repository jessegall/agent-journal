# Asks where the journal goes through the screens written ahead of time, and keeps the place, so running the line again
# goes on at the screen where it stopped with what was typed. Sourced by install.sh after the terminal's menu library.

# Welcomes the user, looks at what this machine has, and asks where the journal goes. Prints the folder and the
# address chosen, as name=value lines; ends with 1 when the user quit, keeping what was typed.
install_menu_run() {
    local release=$1 folder=$2 address=$3 saved answer status=0
    screen_run "$release/installer/menus/install.json" < /dev/tty > /dev/null 2> /dev/tty || quit_install
    offer_docker "$release" || quit_install
    inspect_machine "$release" "${address##*:}" || quit_install
    saved=$(install_place_file)
    write_install_place "$release" "$saved" "$folder" "$address" null
    answer=$(screen_run "$release/installer/menus/install-location.json" "$saved" < /dev/tty 2> /dev/tty) || status=$?
    write_install_place "$release" "$saved" "$folder" "$address" "${answer:-null}"
    [ "$status" -eq 0 ] || quit_install
    jq -r '"folder=" + (.folder | tojson), "address=" + (.address | tojson)' "$saved"
}

# Runs the install steps beside the progress screen, which shows each step as it begins; the screen goes on by itself
# when they end. What the steps printed is kept, and shown when one failed.
install_with_progress() {
    local release=$1 port=$2 progress log worker status=0
    progress="$(dirname "$(install_place_file)")/install-progress.json"
    log="$progress.log"
    write_findings "$progress" "$(jq -n '{step_preparing: "Done", step_downloading: "Waiting", step_database: "Waiting", step_starting: "Waiting"}')"
    run_marked_steps "$progress" "$port" > "$log" 2>&1 &
    worker=$!
    screen_run "$release/installer/menus/install-progress.json" "$progress" < /dev/tty > /dev/null 2> /dev/tty || :
    wait "$worker" || status=$?
    [ "$status" -eq 0 ] || tail -n 40 "$log" >&2
    rm -f -- "$progress" "$log"
    return "$status"
}

# The steps, with the screen told it may go on when they end, also when one failed.
run_marked_steps() {
    local status=0 INSTALL_PROGRESS_FILE=$1
    # A failing step ends its own shell, so the screen is still told to go on.
    (run_install_steps "$2") || status=$?
    mark_install_step "$1" finished
    return "$status"
}

# Marks the step that begins as running and the one before it as done; finished ends the screen.
mark_install_step() {
    local found
    found=$(jq -c --arg step "$2" '
        (to_entries | map(select(.value == "Running") | .key)) as $running
        | reduce $running[] as $key (.; .[$key] = "Done")
        | if $step == "finished" then . + {finished: "yes"} else .["step_" + $step] = "Running" end' "$1")
    write_findings "$1" "$found"
}

quit_install() {
    printf 'Nothing was installed. What you typed is kept for the next time you run the line.\n' >&2
    exit 1
}

# Looking at the requirements runs beside the screen and writes what it finds; the screen shows each as it comes, and
# goes on by itself once all are found. While Docker does not answer, it keeps asking.
inspect_machine() {
    local release=$1 port=$2 results inspector status=0
    results="$(dirname "$(install_place_file)")/install-requirements.json"
    write_findings "$results" '{}'
    inspect_requirements "$results" "$port" &
    inspector=$!
    screen_run "$release/installer/menus/install-requirements.json" "$results" < /dev/tty > /dev/null 2> /dev/tty || status=$?
    kill "$inspector" 2> /dev/null
    rm -f -- "$results"
    return "$status"
}

inspect_requirements() {
    local results=$1 port=$2 found
    found=$(jq -n --arg system "$(system_name)" --arg waiting "Waiting" '{
        found_system: $system, found_docker: $waiting, found_docker_running: $waiting,
        found_compose: $waiting, found_address: $waiting}')
    write_findings "$results" "$found"
    until command -v docker > /dev/null 2>&1; do
        found=$(with_finding "$found" docker "Not installed")
        write_findings "$results" "$found"
        sleep 2
    done
    found=$(with_finding "$found" docker "Installed")
    write_findings "$results" "$found"
    until docker info --format '{{.ServerVersion}}' > /dev/null 2>&1; do
        found=$(with_finding "$found" docker_running "Waiting for Docker")
        write_findings "$results" "$found"
        sleep 2
    done
    found=$(with_finding "$found" docker_running "Yes")
    found=$(with_finding "$found" compose "$(docker compose version --short 2> /dev/null || printf 'Not installed')")
    found=$(with_finding "$found" address "$(address_state "$port")")
    write_findings "$results" "$found"
    sleep 1
    write_findings "$results" "$(printf '%s\n' "$found" | jq -c '. + {finished: "yes"}')"
}

# The operating system and processor, and whether Linux runs inside Windows.
system_name() {
    local name
    name="$(uname -s), $(uname -m)"
    if grep -qi microsoft /proc/version 2> /dev/null; then
        name="$name, Windows Subsystem for Linux"
    fi
    printf '%s\n' "$name"
}

with_finding() {
    printf '%s\n' "$1" | jq -c --arg name "found_$2" --arg value "$3" '.[$name] = $value'
}

address_state() {
    if is_port_taken "$1"; then printf 'In use\n'; else printf 'Free\n'; fi
}

# What was found is written whole: beside the file, then moved over it.
write_findings() {
    printf '%s\n' "$2" > "$1.new" && mv "$1.new" "$1"
}

# The installer's place lies in the user's own state folder, outside every installation.
install_place_file() {
    local folder
    folder="${XDG_STATE_HOME:-$HOME/.local/state}/journal"
    mkdir -p "$folder" && chmod 700 "$folder"
    printf '%s\n' "$folder/install-place.json"
}

# The place is written whole: beside the saved one, then moved over it.
write_install_place() {
    local release=$1 saved=$2 before=null
    [ -s "$saved" ] && before=$(cat "$saved")
    jq -n --argjson saved "$before" --arg folder "$3" --arg address "$4" --argjson answer "$5" \
        -f "$release/installer/install-state.jq" > "$saved.new" && mv "$saved.new" "$saved"
}

# A finished installation forgets the place, so a later run starts at the first screen.
forget_install_place() {
    rm -f -- "$(install_place_file)"
}
