# Asks where the journal goes through the screens written ahead of time, and keeps the place, so running the line again
# goes on at the screen where it stopped with what was typed. Sourced by install.sh after the terminal's menu library.

# Welcomes the user, looks at what this machine has, and asks where the journal goes until that folder is free. Prints
# the folder and the address chosen, as name=value lines; ends with 1 when the user quit, keeping what was typed.
install_menu_run() {
    local release=$1 folder=$2 address=$3
    screen_run "$release/installer/menus/install.json" < /dev/tty > /dev/null 2> /dev/tty || quit_install
    offer_docker "$release" || quit_install
    inspect_machine "$release" "${address##*:}" || quit_install
    choose_install_place "$release" "$folder" "$address"
}

# Asks where the journal goes until the folder chosen is free, and prints the place as name=value lines.
choose_install_place() {
    local release=$1 folder=$2 address=$3 place chosen status
    while :; do
        status=0
        place=$(ask_install_place "$release" "$folder" "$address") || quit_install
        chosen=$(absolute_folder "$(place_value "$place" folder)")
        if ! keep_address_error "$(place_value "$place" address)"; then
            continue
        fi
        clear_chosen_folder "$release" "$chosen" || status=$?
        [ "$status" -ne 0 ] || break
        [ "$status" -ne 2 ] || fail "Docker does not answer: start Docker, then run the install line again."
    done
    printf '%s\n' "$place"
}

# Asks for the folder and the address, offering what was typed the last time, and prints both as name=value lines; ends
# with 1 when the user quits.
ask_install_place() {
    local release=$1 folder=$2 address=$3 saved answer status=0
    saved=$(install_place_file)
    write_install_place "$release" "$saved" "$folder" "$address" null
    answer=$(screen_run "$release/installer/menus/install-location.json" "$saved" < /dev/tty 2> /dev/tty) || status=$?
    write_install_place "$release" "$saved" "$folder" "$address" "${answer:-null}"
    [ "$status" -eq 0 ] || return 1
    jq -r '"folder=" + (.folder | tojson), "address=" + (.address | tojson)' "$saved"
}

# Checks the address typed and keeps what is wrong with it for the next showing of the screen, beside what was typed;
# ends with 1 when something is wrong.
keep_address_error() {
    local error saved found
    error=$(address_error_of "$1")
    [ -n "$error" ] || return 0
    saved=$(install_place_file)
    found=$(jq -c --arg error "$error" '. + {screen: "install-location", address_error: $error}' "$saved")
    write_findings "$saved" "$found"
    return 1
}

# What is wrong with the address typed; nothing when the journal can listen there. It answers only on this machine.
address_error_of() {
    local host port
    port=${1##*:}
    host=${1%:*}
    [ "$host" = "$1" ] && host=localhost
    case "$host" in
        localhost | 127.0.0.1) ;;
        *)
            printf '%s\n' "The journal answers only on this machine: keep localhost and change the port."
            return
            ;;
    esac
    if ! is_port_number "$port"; then
        printf '%s\n' "Type a port number from 1 to 65535."
    elif is_port_taken "$port"; then
        printf 'Port %s is in use: type another.\n' "$port"
    fi
}

# The value of that name among the name=value lines of the chosen place.
place_value() {
    printf '%s\n' "$1" | sed -n "s/^$2=//p" | jq -r .
}

# Runs the install steps beside the progress screen until they succeed: a step that stops shows what failed, and Try
# again runs the steps once more with the keys, the database and the data kept. Ends with 1 when the user quits.
install_until_done() {
    local release=$1 folder=$2 failed
    failed=$(install_with_progress "$release" "$folder")
    while [ -n "$failed" ]; do
        # Esc on the progress screen stops the install; the installer ends with a line that says so.
        [ "$failed" != quit ] || fail "The install was stopped. Run the install line again to go on."
        offer_try_again "$release" "$failed" || return 1
        keep_port_free "$folder"
        failed=$(install_with_progress "$release" "$folder")
    done
}

# Runs the install steps beside the progress screen, which shows each step as it begins; the screen goes on by itself
# when they end. Prints the step that stopped, and keeps what the steps printed for its details; prints nothing when
# every step finished.
install_with_progress() {
    local release=$1 progress worker answer status=0
    progress=$(install_progress_file)
    write_findings "$progress" "$(jq -n --argjson now "$(date +%s)" '{step_preparing: "Waiting", step_downloading: "Waiting", step_installing: "Waiting", step_database: "Waiting", steps_done: 0, steps_total: 4, current_step: "Preparing", current_done: 0, current_total: null, current_started: $now}')"
    rm -f -- "${INSTALL_FAILURE:-}"
    run_marked_steps "$progress" > "$progress.log" 2>&1 &
    worker=$!
    mkdir -p "$INSTALL_WORK" && printf '%s\n' "$worker" > "$INSTALL_WORK/worker"
    # Esc and Ctrl+C stop the install and what it runs; D shows its last lines; the screen ends by itself when the steps
    # end.
    while :; do
        answer=$(screen_run "$release/installer/menus/install-progress.json" "$progress" < /dev/tty 2> /dev/tty) || {
            stop_install_worker
            rm -f -- "$progress" "$progress.log"
            printf 'quit\n'
            return 0
        }
        case "$(printf '%s\n' "$answer" | jq -r '.key // ""')" in
            D | d) show_install_details "$1" "$(jq -r '.title // "Installing Agent Journal"' "$1/installer/menus/install-progress.json")" ;;
            *) break ;;
        esac
    done
    wait "$worker" || status=$?
    rm -f -- "$INSTALL_WORK/worker"
    [ "$status" -eq 0 ] || failed_step "$progress"
    rm -f -- "$progress"
    [ "$status" -ne 0 ] || rm -f -- "$progress.log"
}

# A step still running when the installer is stopped goes with it, and so does every program it started.
stop_install_worker() {
    local worker
    worker=$(cat "$INSTALL_WORK/worker" 2> /dev/null) || return 0
    stop_process_tree "$worker"
    rm -f -- "$INSTALL_WORK/worker"
}

stop_process_tree() {
    local child
    for child in $(pgrep -P "$1" 2> /dev/null); do
        stop_process_tree "$child"
    done
    kill "$1" 2> /dev/null || :
}

install_progress_file() {
    printf '%s/install-progress.json\n' "$(dirname "$(install_place_file)")"
}

# The step that was running when the steps stopped.
failed_step() {
    jq -r 'to_entries | map(select(.key | startswith("step_"))) | map(select(.value == "Stopped")) | (first.key // "step_installing") | ltrimstr("step_")' "$1"
}

# Says which step stopped, why and what to do; D shows the last lines the steps printed. Ends with 1 when the user
# quits.
offer_try_again() {
    local release=$1 values answer
    values="$(install_progress_file).failure"
    failure_values "$2" "$(failure_reason)" > "$values" || return 1
    while :; do
        answer=$(screen_run "$release/installer/menus/install-failure.json" "$values" < /dev/tty 2> /dev/tty) || return 1
        case "$(printf '%s\n' "$answer" | jq -r '.key // ""')" in
            D | d) show_install_details "$release" "$(jq -r '.failed_title' "$values")" ;;
            *)
                rm -f -- "$values"
                return 0
                ;;
        esac
    done
}

# The screen's values for the step that stopped: its name, the reason the step gave, and what to do.
failure_values() {
    case "$1" in
        preparing) failure_of "Preparing stopped" "$2" "Check that you may write in the folder, then try again." ;;
        downloading) failure_of "Downloading stopped" "$2" "Check your internet connection, then try again." ;;
        database) failure_of "Setting up the database stopped" "$2" "Check that Docker is running, then try again." ;;
        *) failure_of "Installing stopped" "$2" "Check that Docker is running, then try again." ;;
    esac
}

failure_of() {
    jq -n --arg title "$1" --arg text "${2:-Press D to see the details.}" --arg hint "$3" \
        '{failed_title: $title, failed_text: $text, failed_hint: $hint}'
}

# The reason the stopped step gave, which it wrote as its last words.
failure_reason() {
    [ ! -f "${INSTALL_FAILURE:-}" ] || head -n 1 "$INSTALL_FAILURE"
}

# The last 20 lines the steps printed, on the details screen under the title given, without the codes a program uses to
# colour or move the cursor.
show_install_details() {
    local values
    values="$(install_progress_file).details"
    tail -n 20 "$(install_progress_file).log" 2> /dev/null | tr -cd '\11\12\40-\176' |
        jq -R -s --arg title "$2" '{failed_title: $title, details: (split("\n") | map(select(. != "")))}' > "$values" || return 0
    screen_run "$1/installer/menus/install-details.json" "$values" < /dev/tty > /dev/null 2> /dev/tty || :
    rm -f -- "$values"
}

# The containers stop, keeping their data; a port another program took in the meantime is swapped for a free one.
keep_port_free() {
    local port
    # A try that stopped before the folder was prepared has nothing running and no port of its own yet.
    [ -f "$1/.env" ] || return 0
    cd "$1" || return 0
    docker compose stop > /dev/null 2>&1 || :
    port=$(read_setting APP_PORT)
    is_port_taken "$port" || return 0
    port=$(find_free_port "$port")
    set_setting APP_PORT "$port"
    set_setting APP_URL "http://localhost:$port"
}

# The last screen says where the journal answers; O opens its setup page with the system's own opener.
show_ready() {
    local release=$1 values answer
    values="$(install_progress_file).ready"
    jq -n --arg address "$2/setup" --arg reach "$(remote_reach_line "$2")" --arg folder "Installed in $3" \
        '{setup_address: $address, reach: $reach, installed_in: $folder}' > "$values"
    while answer=$(screen_run "$release/installer/menus/install-ready.json" "$values" < /dev/tty 2> /dev/tty); do
        case "$(printf '%s\n' "$answer" | jq -r '.key // ""')" in
            O | o) open_address "$2/setup" ;;
            *) break ;;
        esac
    done
    rm -f -- "$values"
}

# Over SSH the journal answers only on the server itself, so the person forwards its port from their own machine first;
# prints nothing for an install at the machine itself.
remote_reach_line() {
    local port server
    [ -n "${SSH_CONNECTION:-}" ] || return 0
    port=${1##*:}
    server=$(printf '%s\n' "$SSH_CONNECTION" | cut -d ' ' -f 3)
    printf 'Over SSH, first run on your own machine: ssh -L %s:localhost:%s %s@%s\n' "$port" "$port" "$(id -un)" "$server"
}

open_address() {
    if [ "$(uname -s)" = Darwin ]; then
        open "$1"
    elif command -v wslview > /dev/null 2>&1; then
        wslview "$1"
    elif command -v xdg-open > /dev/null 2>&1; then
        xdg-open "$1"
    fi > /dev/null 2>&1 || :
}

# The steps, with the screen told it may go on when they end, also when one failed.
run_marked_steps() {
    local status=0 INSTALL_PROGRESS_FILE=$1
    # A failing step ends its own shell, so the screen is still told to go on.
    (run_install_steps) || status=$?
    if [ "$status" -eq 0 ]; then
        mark_install_step "$1" finished
    else
        mark_install_step "$1" stopped
    fi
    return "$status"
}

# Marks the step that begins as running and the one before it as done; finished ends the screen, and stopped ends it
# with the running step marked as the one that stopped.
mark_install_step() {
    local found
    found=$(jq -c --arg step "$2" --arg label "${3:-}" --argjson now "$(date +%s)" '
        (to_entries | map(select(.value == "Running") | .key)) as $running
        | if $step == "stopped" then reduce $running[] as $key (.; .[$key] = "Stopped") + {finished: "yes"}
          else reduce $running[] as $key (.; .[$key] = "Done")
            | if $step == "finished" then . + {finished: "yes", steps_done: .steps_total}
              else .["step_" + $step] = "Running"
                | (["preparing", "downloading", "installing", "database"] | index($step) // 0) as $index
                | . + {current_step: $label, current_done: 0, current_total: null, current_started: $now,
                    steps_index: $index, steps_done: $index}
              end
          end' "$1")
    write_findings "$1" "$found"
}

# How far the step in hand is: done of its total, which its bar shows as a percent and the Steps bar adds to the steps
# done.
mark_install_amount() {
    local found
    found=$(jq -c --argjson done "$2" --argjson total "$3" \
        '. + {current_done: $done, current_total: $total, steps_done: ((.steps_index // 0) + (if $total > 0 then $done / $total else 0 end))}' "$1")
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
    # The screen stays until Enter once every check is done; Enter before that shows it again.
    while :; do
        screen_run "$release/installer/menus/install-requirements.json" "$results" < /dev/tty > /dev/null 2> /dev/tty || {
            status=$?
            break
        }
        [ "$(jq -r '.checked // ""' "$results")" = yes ] && break
    done
    kill "$inspector" 2> /dev/null
    rm -f -- "$results"
    return "$status"
}

inspect_requirements() {
    local results=$1 port=$2 found
    found=$(jq -n --arg system "$(system_name)" --arg waiting "Waiting" '{
        found_system: $system, found_docker: $waiting, found_docker_running: $waiting,
        found_compose: $waiting, found_address: $waiting, found_space: $waiting}')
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
    found=$(with_finding "$found" space "$(free_space)")
    write_findings "$results" "$(printf '%s\n' "$found" | jq -c '. + {checked: "yes"}')"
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

# The free space of the disk with the user's home folder, where the journal goes unless they choose otherwise.
free_space() {
    df -Pk "$HOME" | awk 'NR == 2 { space = int($4 / 1048576); printf "%s%d GB\n", (space < 10 ? "Only " : ""), space }'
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
