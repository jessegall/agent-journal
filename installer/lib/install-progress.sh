# The screen of the install itself: its steps, their output on request, and what to do after one that failed.
# Sourced by install.sh through libraries.sh.

# Runs the steps beside the progress screen until they succeed: a step that stops shows what failed, and Try again runs
# the steps once more with the keys, the database and the data kept. Ends with 1 when the user quits:
#   install_until_done <release> <folder> <name of the screen> <function with the steps> [its arguments...]
install_until_done() {
    local release=$1 folder=$2 screen=$3 failed outcome
    shift 3
    outcome="$INSTALL_WORK/outcome"
    mkdir -p "$INSTALL_WORK"
    # The steps run in this shell, not in a command substitution, so their worker gets a process group of its own that
    # a stop takes down whole.
    install_with_progress "$release" "$folder" "$screen" "$@" > "$outcome"
    failed=$(cat "$outcome")
    while [ -n "$failed" ]; do
        # Esc on the progress screen stops the install; the installer ends with a line that says so.
        [ "$failed" != quit ] || fail "$(print_text menu.stopped)"
        offer_try_again "$release" "$failed" "$folder" || return 1
        keep_port_free "$folder"
        install_with_progress "$release" "$folder" "$screen" "$@" > "$outcome"
        failed=$(cat "$outcome")
    done
    rm -f -- "$outcome"
}

# Runs the install steps beside the progress screen, which shows each step as it begins and the details open; the
# screen goes on by itself when they end. Prints the step that stopped, and keeps what the steps printed for its
# details; prints nothing when every step finished.
install_with_progress() {
    local release=$1 folder=$2 screen="$1/installer/menus/$3.json" progress worker status=0 DETAILS_FOLDER=$2
    shift 3
    progress=$(install_progress_file)
    write_findings "$progress" "$(HOME=/dev/null jq --argjson now "$(date +%s)" -f "$release/installer/install-progress.jq" "$screen")"
    show_details "$progress"
    rm -f -- "${INSTALL_FAILURE:-}"
    start_install_worker "$progress" "$@"
    worker=$!
    mkdir -p "$INSTALL_WORK" && printf '%s\n' "$worker" > "$INSTALL_WORK/worker"
    # Esc and Ctrl+C stop the install and what it runs; D shows or hides its last lines under the bars; the screen ends
    # by itself when the steps end.
    run_screen "$screen" "$progress" || {
        stop_details_feeder "$progress"
        stop_install_worker
        rm -f -- "$progress" "$progress.log" "$progress.more"
        printf 'quit\n'
        return 0
    }
    stop_details_feeder "$progress"
    wait "$worker" || status=$?
    rm -f -- "$INSTALL_WORK/worker" "$progress.more"
    [ "$status" -eq 0 ] || failed_step "$progress"
    rm -f -- "$progress"
    [ "$status" -ne 0 ] || rm -f -- "$progress.log"
}

# Shows the last lines the steps printed under the bars, or hides them again, and keeps the progress screen.
action_toggle_details() {
    stop_details_feeder "$2"
    if has_open_details "$2"; then
        hide_details "$2"
    else
        show_details "$2"
    fi
    return 3
}

# Whether the screen shows its details now, by what its values say.
has_open_details() {
    [ "$(HOME=/dev/null jq -r '.details != null' "$1.more" 2> /dev/null)" = true ]
}

# The details open: the last lines the steps printed, kept current beside the screen's values by one feeder at a time.
show_details() {
    local label
    stop_details_feeder "$1"
    label=$(print_text menu.hide_details)
    write_findings "$1.more" "$(HOME=/dev/null jq -n -c --arg words "$label" '{details_label: $words, details: []}')"
    refresh_details "$1" "$DETAILS_FOLDER" &
    printf '%s\n' "$!" > "$1.feeder"
}

# Stops keeping the last lines beside the progress screen's values, and waits until it ended, so nothing writes them
# after this.
stop_details_feeder() {
    local feeder
    [ -f "$1.feeder" ] || return 0
    feeder=$(cat "$1.feeder")
    kill "$feeder" 2> /dev/null || :
    wait "$feeder" 2> /dev/null || :
    rm -f -- "$1.feeder"
}

# The details closed: no lines at all, so neither their title nor their room shows, and the key that shows them.
hide_details() {
    local label
    label=$(print_text menu.show_details)
    write_findings "$1.more" "$(HOME=/dev/null jq -n -c --arg words "$label" '{details_label: $words, details: null}')"
}

# Keeps the last lines the steps printed beside the screen's values while the details are open, looking every second and
# reading them anew once something was written.
refresh_details() {
    local project lines label log=${DETAILS_LOG:-$1.log} mark=$1.read round=0
    # Details that were just opened are empty, so they are read at once.
    rm -f -- "$mark"
    # A stop waits for the line in hand to end, as a jq left behind would write to nobody; only the pause ends at once.
    : &
    trap 'kill "$!" 2> /dev/null || :; exit 0' TERM
    label=$(print_text menu.hide_details)
    while :; do
        if are_details_due "$mark" "$log" "$2/.env" "$round"; then
            : > "$mark"
            # The settings appear only once a step writes them, so the project's name is read again each time.
            project=$(read_setting COMPOSE_PROJECT_NAME "$2")
            lines=$(print_detail_lines "$log" "$project")
            write_findings "$1.more" "$(HOME=/dev/null jq -n -c --argjson lines "${lines:-[]}" --arg words "$label" '{details_label: $words, details: $lines}')"
        fi
        # Every tenth round reads them anyway.
        round=$(((round + 1) % 10))
        sleep 1 &
        wait "$!"
    done
}

# Whether the log or the settings were written since the lines were last read, or it is a round that reads them anyway.
# A file written in the same second as the mark counts: are_details_due <mark> <log> <settings> <round>
are_details_due() {
    [ "$4" -eq 0 ] || [ ! "$1" -nt "$2" ] || { [ -e "$3" ] && [ ! "$1" -nt "$3" ]; }
}

# The last 13 lines with words the steps printed, each as its source and its message: an image or container is the source of its
# own line, a build step is its service's, a network or volume is Compose's, and any other line stands alone; colour
# codes go and other text, Unicode too, stays.
print_detail_lines() {
    local escape
    escape=$(printf '\033')
    sed "s/${escape}\[[0-9;]*[A-Za-z]//g" "$1" 2> /dev/null | tr -d '\000-\010\013-\037\177' |
        grep -v '^[[:space:]]*$' | tail -n 13 |
        HOME=/dev/null jq -R -s -c --arg project "$2" '[split("\n")[] | select(. != "")
            | (first(capture("^ *(?<kind>Image|Container|Network|Volume) (?<name>[^ ]+) +(?<status>.+)$")) // null) as $found
            | (first(capture("^#[0-9]+ \\[(?<name>[^\\] ]+)[^\\]]*\\] *(?<step>.*)$")) // null) as $built
            | if $found == null and $built != null then
                {source: (if $built.name == "internal" then "build" else $built.name end), text: $built.step}
              elif $found == null then {source: "", text: .}
              elif $found.kind == "Network" or $found.kind == "Volume" then
                {source: "compose", text: ($found.kind + " " + $found.name + " " + ($found.status | ascii_downcase | rtrimstr(" ")))}
              else {source: ($found.name | sub("^" + $project + "[-_]"; "") | sub(":.*$"; "") | sub("^.*/"; "") | sub("-[0-9]+$"; "")),
                    text: ($found.kind + " " + ($found.status | ascii_downcase | rtrimstr(" ")))} end]'
}

# Runs the steps in the background in a process group of their own, so every program a step starts can be stopped with it.
start_install_worker() {
    set -m
    run_marked_steps "$@" > "$1.log" 2>&1 &
    set +m
}

# A step still running when the installer is stopped goes with it, and so does every program it started: the whole
# process group first, and the children of the worker for a shell that gave it no group. It gets a few seconds to clean
# up what it made.
stop_install_worker() {
    local worker seconds=0
    worker=$(cat "$INSTALL_WORK/worker" 2> /dev/null) || return 0
    kill -TERM "-$worker" 2> /dev/null || :
    stop_process_tree "$worker"
    while [ "$seconds" -lt 8 ] && kill -0 "-$worker" 2> /dev/null; do
        sleep 1
        seconds=$((seconds + 1))
    done
    kill -KILL "-$worker" 2> /dev/null || :
    rm -f -- "$INSTALL_WORK/worker"
}

install_progress_file() {
    printf '%s/install-progress.json\n' "$(dirname "$(print_location_file)")"
}

# The step that was running when the steps stopped.
failed_step() {
    HOME=/dev/null jq -r 'to_entries | map(select(.key | startswith("step_"))) | map(select(.value == "Stopped")) | (first.key // "step_installing") | ltrimstr("step_")' "$1"
}

# Says which step stopped, why and what to do; D shows or hides the last lines the steps printed under it. Ends with 1
# when the user quits.
offer_try_again() {
    local release=$1 values status=0 DETAILS_FOLDER=$3 DETAILS_LOG
    values="$(install_progress_file).failure"
    DETAILS_LOG="$(install_progress_file).log"
    build_step_failure_values "$2" "$(read_failure_reason)" > "$values" || return 1
    hide_details "$values"
    run_screen_alone "$release/installer/menus/install-failure.json" "$values" || status=$?
    stop_details_feeder "$values"
    rm -f -- "$values" "$values.more"
    return "$status"
}

# The screen's values for the step that stopped: its name, the reason the step gave, and what to do.
build_step_failure_values() {
    case "$1" in
        preparing) build_failure_values "$(print_text menu.preparing_stopped)" "$2" "$(print_text menu.preparing_hint)" ;;
        downloading) build_failure_values "$(print_text menu.downloading_stopped)" "$2" "$(print_text menu.downloading_hint)" ;;
        images) build_failure_values "$(print_text menu.downloading_stopped)" "$2" "$(print_text menu.docker_hint)" ;;
        data | schema | serve) build_failure_values "$(print_text menu.cluster_stopped)" "$2" "$(print_text menu.cluster_hint)" ;;
        database) build_failure_values "$(print_text menu.database_stopped)" "$2" "$(print_text menu.docker_hint)" ;;
        *) build_failure_values "$(print_text menu.installing_stopped)" "$2" "$(print_text menu.docker_hint)" ;;
    esac
}

build_failure_values() {
    HOME=/dev/null jq -n --arg title "$1" --arg text "${2:-$(print_text menu.see_details)}" --arg hint "$3" \
        '{failed_title: $title, failed_text: $text, failed_hint: $hint}'
}

# The reason the stopped step gave, which it wrote as its last words.
read_failure_reason() {
    [ ! -f "${INSTALL_FAILURE:-}" ] || head -n 1 "$INSTALL_FAILURE"
}

# The containers stop, keeping their data; a port another program took in the meantime is swapped for a free one.
keep_port_free() {
    local port
    # A try that stopped before the folder was prepared has nothing running and no port of its own yet.
    [ -f "$1/.env" ] || return 0
    cd "$1" || return 0
    docker compose stop > /dev/null 2>&1 || :
    keep_play_port_free
    port=$(read_setting APP_PORT)
    is_port_taken "$port" || return 0
    port=$(find_free_port "$port")
    set_setting APP_PORT "$port"
    set_setting APP_URL "http://localhost:$port"
}

# A port of Play another program took meanwhile is swapped for a free one.
keep_play_port_free() {
    local port
    port=$(read_setting JOURNAL_PLAY_PORT)
    [ -n "$port" ] && is_port_taken "$port" || return 0
    port=$(find_play_port) || return 0
    set_setting JOURNAL_PLAY_PORT "$port"
}

# The steps of that function, with the screen told it may go on when they end, also when one failed.
run_marked_steps() {
    local status=0 INSTALL_PROGRESS_FILE=$1
    # A failing step ends its own shell, so the screen is still told to go on.
    shift
    ("$@") || status=$?
    if [ "$status" -eq 0 ]; then
        mark_install_step "$INSTALL_PROGRESS_FILE" finished
    else
        mark_install_step "$INSTALL_PROGRESS_FILE" stopped
    fi
    return "$status"
}

# Marks the step that begins as running and the one before it as done; finished ends the screen, and stopped ends it
# with the running step marked as the one that stopped.
mark_install_step() {
    local found
    found=$(HOME=/dev/null jq -c --arg step "$2" --arg words "${3:-}" --argjson now "$(date +%s)" '
        (to_entries | map(select(.value == "Running") | .key)) as $running
        | if $step == "stopped" then reduce $running[] as $key (.; .[$key] = "Stopped") + {finished: "yes"}
          else reduce $running[] as $key (.; .[$key] = "Done")
            | if $step == "finished" then . + {finished: "yes"}
              else .["step_" + $step] = "Running"
                | . + {current_step: $words, current_done: 0, current_total: null, current_started: $now}
              end
          end' "$1")
    write_findings "$1" "$found"
}

# How far the step in hand is: done of its total, which its bar shows as a percent.
mark_install_amount() {
    local found
    found=$(HOME=/dev/null jq -c --argjson done "$2" --argjson total "$3" \
        '. + {current_done: $done, current_total: $total}' "$1")
    write_findings "$1" "$found"
}
