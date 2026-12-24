# Asks where the journal goes through the screens written ahead of time, and keeps the place, so running the line again
# goes on at the screen where it stopped with what was typed. Sourced by install.sh after the terminal's menu library.

# Welcomes the user, looks at what this machine has, and asks where the journal goes until that folder is free; Esc on
# the folder screen goes back to the checks. Prints the folder and the address chosen, as name=value lines.
install_menu_run() {
    local release=$1 folder=$2 address=$3 location status has_docker=no
    run_one_screen "$release/installer/menus/install.json" < /dev/tty > /dev/null 2> /dev/tty || quit_install
    find_cluster_without_docker
    [ -s "$INSTALL_WORK/cluster" ] || has_docker=yes
    [ "$has_docker" = no ] || offer_docker "$release" || quit_install
    while :; do
        [ "$has_docker" = no ] || inspect_machine "$release" "${address##*:}" || quit_install
        status=0
        choose_machine "$release" "$folder" "$address" || status=$?
        # There are no checks to go back to before the question where the journal goes.
        [ "$status" -ne 2 ] || [ "$has_docker" = yes ] || quit_install
        [ "$status" -eq 0 ] || continue
        if [ "$has_docker" = no ] && [ "$(jq -r '.place' "$(print_location_file)")" != cluster ]; then
            offer_docker "$release" || continue
            has_docker=yes
            inspect_machine "$release" "${address##*:}" || quit_install
        fi
        location=$(choose_install_location "$release" "$folder" "$(jq -r '.address' "$(print_location_file)")") && break
    done
    printf '%s\n' "$location"
}

# Looks for this machine's own k3s where Docker does not run: a journal that goes in there needs no Docker.
find_cluster_without_docker() {
    mkdir -p "$INSTALL_WORK"
    : > "$INSTALL_WORK/cluster"
    ! is_docker_running && command -v k3s > /dev/null 2>&1 || return 0
    find_cluster > "$INSTALL_WORK/cluster" || :
}

# Asks whether the journal runs on this machine or on a server, and keeps the answer with the address it offers: this
# machine's localhost, or the server's own address; ends with 2 on Esc, and with 1 on Esc at a question after it.
choose_machine() {
    local release=$1 port=${3##*:} saved machine_type
    saved=$(print_location_file)
    write_install_location "$release" "$saved" "$2" "$3" null
    write_cluster_lines "$saved"
    run_screen_alone "$release/installer/menus/install-where.json" "$saved" || return 2
    machine_type=$(jq -r '.place // "machine"' "$saved")
    if [ "$machine_type" = cluster ]; then
        run_screen_alone "$release/installer/menus/install-cluster.json" "$saved" || return 1
    fi
    choose_sharing "$release" "$machine_type" "$saved" || return 1
    jq --arg address "$(offered_host "$machine_type"):$port" '. + {address: $address}' "$saved" > "$saved.new" &&
        mv "$saved.new" "$saved"
}

# Writes the cluster the checks found for the screens that name it and the namespace the journal gets there; without one
# the choice of a cluster does not show.
write_cluster_lines() {
    local context
    context=$(cat "$INSTALL_WORK/cluster" 2> /dev/null || :)
    jq --arg cluster "$context" --arg cluster_line "$(print_text menu.cluster_named context "$context")" \
        --arg namespace_line "$(print_text menu.cluster_namespace namespace "$(cluster_namespace)")" \
        '. + {cluster: $cluster, cluster_line: $cluster_line, namespace_line: $namespace_line}' "$1" > "$1.new" &&
        mv "$1.new" "$1"
}

# On this machine, asks whether the journal may read the home folder; a journal on a server or in a cluster never does, and
# asks how users reach it instead.
choose_sharing() {
    if [ "$2" = machine ]; then
        run_screen_alone "$1/installer/menus/install-sharing.json" "$3" || return 1
        return 0
    fi
    jq '. + {bridge: "off"}' "$3" > "$3.new" && mv "$3.new" "$3"
    choose_reach "$1" "$3"
}

# Asks how users reach the journal on a server, and the domain for the two ways that use one; ends with 1 on Esc.
choose_reach() {
    local reach
    run_screen_alone "$1/installer/menus/install-reach.json" "$2" || return 1
    reach=$(jq -r '.reach // "address"' "$2")
    [ "$reach" = address ] && return 0
    choose_domain "$1" "$2" "$reach"
}

# Asks the domain until the way chosen can use it: a host name, and for a domain the journal serves on a server, ports
# 80 and 443 free there.
choose_domain() {
    local domain refusal way=$3
    # A cluster has its own entrance on those ports.
    [ "$(jq -r '.place' "$2")" != cluster ] || way=proxy
    while :; do
        run_screen_alone "$1/installer/menus/install-domain.json" "$2" || return 1
        domain=$(host_of_address "$(jq -r '.domain // ""' "$2.typed")")
        refusal=$(print_domain_refusal "$domain" "$way")
        if [ -z "$refusal" ]; then
            jq --arg domain "$domain" '. + {domain: $domain, domain_error: ""}' "$2" > "$2.new" && mv "$2.new" "$2"
            await_domain_here "$1" "$2" "$domain" && return 0
            continue
        fi
        jq --arg refusal "$refusal" '. + {domain_error: $refusal}' "$2" > "$2.new" && mv "$2.new" "$2"
    done
}

# Goes on once the domain points at this server, as the server's own resolver or a public one says; until then shows
# where it points and the record to make, and goes on when the user chooses to anyway, as behind a proxy. Ends with 1
# when the user goes back to change the domain.
await_domain_here() {
    local release=$1 state=$2 domain=$3 pointed status
    while ! domain_points_here "$domain"; do
        pointed=$(list_domain_addresses "$domain" | tr '\n' ' ' | sed 's/ $//; s/ /, /g')
        jq --arg check "$(print_domain_check "$domain" "$pointed")" \
            --arg record "$(print_text menu.domain_record domain "$domain" address "$(list_machine_addresses | head -n 1)")" \
            '. + {domain_check: $check, domain_record: $record, domain_answer: ""}' "$state" > "$state.new" &&
            mv "$state.new" "$state"
        status=0
        run_screen_alone "$release/installer/menus/install-domain-check.json" "$state" || status=$?
        [ "$status" -eq 0 ] || return 1
        [ "$(jq -r '.domain_answer // ""' "$state")" != anyway ] || return 0
    done
}

# Whether the domain leads to this server, by the server's own resolver or, for an answer it still keeps from before,
# by a public one.
domain_points_here() {
    local machine_addresses found
    host_points_here "$1" && return 0
    machine_addresses=$(list_machine_addresses)
    for found in $(public_domain_addresses "$1"); do
        ! printf '%s\n' "$machine_addresses" | grep -qxF "$found" || return 0
    done
    return 1
}

# The addresses the domain leads to, by the server's own resolver and a public one, one a line.
list_domain_addresses() {
    { host_addresses "$1"; public_domain_addresses "$1"; } | grep -v '^$' | sort -u
}

# The IPv4 addresses a public resolver gives for the domain, one a line; nothing when it cannot be asked.
public_domain_addresses() {
    curl -q --silent --fail --max-time 5 --header 'accept: application/dns-json' \
        "https://cloudflare-dns.com/dns-query?name=$1&type=A" 2> /dev/null |
        jq -r '.Answer[]? | select(.type == 1) | .data' 2> /dev/null || :
}

# The line that says where the domain points, or that it points nowhere yet.
print_domain_check() {
    if [ -z "$2" ]; then
        print_text menu.domain_points_nowhere domain "$1"
    else
        print_text menu.domain_points_elsewhere domain "$1" addresses "$2"
    fi
}

# The host of what was typed: a whole address such as https://journal.example.com/ gives journal.example.com, in small
# letters, without spaces around it.
host_of_address() {
    printf '%s\n' "$1" | tr -d ' ' | sed 's|^[A-Za-z][A-Za-z0-9+.-]*://||; s|[/?#].*$||; s|:[0-9]*$||' | tr 'A-Z' 'a-z'
}

# Why the domain cannot be used the way chosen; nothing when it can.
print_domain_refusal() {
    case "$1" in
        '' | *[!A-Za-z0-9.-]* | .* | *. | *..*)
            print_text menu.domain_invalid
            return
            ;;
    esac
    [ "$2" = served ] || return 0
    if is_port_taken 80 || is_port_taken 443; then
        print_text menu.web_ports_taken
    fi
}

# The host the address screen offers: localhost on this machine, the server's first address on a server.
offered_host() {
    [ "$1" = server ] || { printf 'localhost\n'; return; }
    list_machine_addresses | head -n 1
}

# The addresses this machine is reached at, besides the loopback ones, one a line.
list_machine_addresses() {
    if command -v hostname > /dev/null 2>&1 && hostname -I > /dev/null 2>&1; then
        hostname -I | tr ' ' '\n' | grep -v '^$' | grep -v '^127\.' | grep -v ':'
    else
        ifconfig 2> /dev/null | inet_addresses
    fi
}

# The address of each inet line ifconfig wrote on standard input, besides the loopback ones.
inet_addresses() {
    local family address rest
    while read -r family address rest; do
        [ "$family" = inet ] || continue
        case $address in
            127.*) ;;
            *) printf '%s\n' "$address" ;;
        esac
    done
}

# The addresses a host name or address leads to, one a line.
host_addresses() {
    case "$1" in
        *[!0-9.]*) ;;
        *)
            printf '%s\n' "$1"
            return
            ;;
    esac
    if command -v getent > /dev/null 2>&1; then
        getent ahostsv4 "$1" | cut -d ' ' -f 1 | sort -u
    else
        dscacheutil -q host -a name "$1" 2> /dev/null | sed -n 's/^ip_address:[[:space:]]*//p'
    fi
}

# Whether the host leads to one of this machine's own addresses.
host_points_here() {
    local machine_addresses found
    machine_addresses=$(list_machine_addresses)
    for found in $(host_addresses "$1"); do
        ! printf '%s\n' "$machine_addresses" | grep -qxF "$found" || return 0
    done
    return 1
}

# Asks where the journal goes until the folder chosen is free, and prints the place as name=value lines; ends with 1 on
# Esc. A cluster has no folder to ask for.
choose_install_location() {
    local release=$1 folder=$2 address=$3 location chosen status saved
    saved=$(print_location_file)
    if [ "$(jq -r '.place' "$saved")" = cluster ]; then
        jq -r -f "$release/installer/install-answers.jq" "$saved"
        return 0
    fi
    while :; do
        status=0
        location=$(read_install_location "$release" "$folder" "$address") || return 1
        chosen=$(absolute_folder "$(read_location_value "$location" folder)")
        if ! keep_address_error "$(read_location_value "$location" address)" "$chosen"; then
            continue
        fi
        if ! keep_name_error "$(read_location_value "$location" name)"; then
            continue
        fi
        clear_chosen_folder "$release" "$chosen" || status=$?
        [ "$status" -ne 0 ] || break
        [ "$status" -ne 2 ] || fail "$(print_text menu.docker_silent)"
    done
    printf '%s\n' "$location"
}

# Asks for the folder and the address, offering what was typed the last time, and prints both as name=value lines; ends
# with 1 when the user quits.
read_install_location() {
    local release=$1 folder=$2 address=$3 saved choice status=0
    saved=$(print_location_file)
    write_install_location "$release" "$saved" "$folder" "$address" null
    write_reach_note "$saved"
    choice=$(run_one_screen "$release/installer/menus/install-location.json" "$saved" < /dev/tty 2> /dev/tty) || status=$?
    write_install_location "$release" "$saved" "$folder" "$address" "${choice:-null}"
    # A quit stops the installer, a subshell this was asked from included, as Ctrl+C does.
    [ "$status" -ne 130 ] || { kill -INT 0; exit 130; }
    [ "$status" -eq 0 ] || return 1
    jq -r -f "$release/installer/install-answers.jq" "$saved"
}

# Checks the address typed for the journal in that folder and keeps what is wrong with it for the next showing of the screen, beside what was typed;
# ends with 1 when something is wrong.
keep_address_error() {
    local error saved found
    error=$(address_error_of "$1" "$2")
    [ -n "$error" ] || return 0
    saved=$(print_location_file)
    found=$(jq -c --arg error "$error" '. + {screen: "install-location", address_error: $error}' "$saved")
    write_findings "$saved" "$found"
    return 1
}

# Checks the name typed and keeps what is wrong with it for the next showing of the screen; ends with 1 when it is wrong.
keep_name_error() {
    local error saved found
    error=$(name_error_of "$1")
    [ -n "$error" ] || return 0
    saved=$(print_location_file)
    found=$(jq -c --arg error "$error" '. + {screen: "install-location", name_error: $error}' "$saved")
    write_findings "$saved" "$found"
    return 1
}

# What is wrong with the name typed: it is written into the journal's settings, so it holds only plain characters.
name_error_of() {
    case "$1" in
        '') print_text menu.name_empty ;;
        *[!A-Za-z0-9\ ._\'-]*) print_text menu.name_characters ;;
        *) [ "${#1}" -le 40 ] || print_text menu.name_characters ;;
    esac
}

# The name the location screen offers: this machine's own name, so two journals in one browser are told apart.
propose_name() {
    printf '%s journal\n' "$(hostname -s 2> /dev/null || hostname)"
}

# What is wrong with the address typed; nothing when the journal in that folder can listen there. It answers only on
# this machine.
address_error_of() {
    local host port machine_type
    port=${1##*:}
    host=${1%:*}
    [ "$host" = "$1" ] && host=localhost
    machine_type=$(jq -r '.place // "machine"' "$(print_location_file)" 2> /dev/null)
    case "$machine_type:$host" in
        machine:localhost | machine:127.0.0.1) ;;
        machine:*)
            print_text menu.address_elsewhere
            return
            ;;
        server:localhost | server:127.0.0.1)
            print_text menu.address_server
            return
            ;;
        *)
            if ! host_points_here "$host"; then
                print_text menu.address_not_here host "$host"
                return
            fi
            ;;
    esac
    if ! is_port_number "$port"; then
        print_text menu.port_number
    elif is_port_taken_by_others "$port" "$2"; then
        print_text menu.port_in_use port "$port"
    fi
}

# The value of that name among the name=value lines of the chosen place.
read_location_value() {
    printf '%s\n' "$1" | sed -n "s/^$2=//p" | jq -r .
}

# Runs the steps, a function's name, beside the progress screen named until they succeed: a step that stops shows what failed, and Try
# again runs the steps once more with the keys, the database and the data kept. Ends with 1 when the user quits.
install_until_done() {
    local release=$1 folder=$2 screen=$3 steps=$4 failed outcome
    outcome="$INSTALL_WORK/outcome"
    mkdir -p "$INSTALL_WORK"
    # The steps run in this shell, not in a command substitution, so their worker gets a process group of its own that
    # a stop takes down whole.
    install_with_progress "$release" "$folder" "$screen" "$steps" > "$outcome"
    failed=$(cat "$outcome")
    while [ -n "$failed" ]; do
        # Esc on the progress screen stops the install; the installer ends with a line that says so.
        [ "$failed" != quit ] || fail "$(print_text menu.stopped)"
        offer_try_again "$release" "$failed" "$folder" || return 1
        keep_port_free "$folder"
        install_with_progress "$release" "$folder" "$screen" "$steps" > "$outcome"
        failed=$(cat "$outcome")
    done
    rm -f -- "$outcome"
}

# Runs the install steps beside the progress screen, which shows each step as it begins and the details open; the
# screen goes on by itself when they end. Prints the step that stopped, and keeps what the steps printed for its
# details; prints nothing when every step finished.
install_with_progress() {
    local release=$1 folder=$2 screen="$1/installer/menus/$3.json" steps=$4 progress worker status=0 DETAILS_FOLDER=$2
    progress=$(install_progress_file)
    write_findings "$progress" "$(jq --argjson now "$(date +%s)" -f "$release/installer/install-progress.jq" "$screen")"
    show_details "$progress"
    rm -f -- "${INSTALL_FAILURE:-}"
    start_install_worker "$progress" "$steps"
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
    [ "$(jq -r '.details != null' "$1.more" 2> /dev/null)" = true ]
}

# The details open: the last lines the steps printed, kept current beside the screen's values by one feeder at a time.
show_details() {
    local label
    stop_details_feeder "$1"
    label=$(print_text menu.hide_details)
    write_findings "$1.more" "$(jq -n -c --arg label "$label" '{details_label: $label, details: []}')"
    refresh_details "$1" "$DETAILS_FOLDER" &
    printf '%s\n' "$!" > "$1.feeder"
}

# Stops keeping the last lines beside the progress screen's values, when they are kept.
stop_details_feeder() {
    [ -f "$1.feeder" ] || return 0
    kill "$(cat "$1.feeder")" 2> /dev/null || :
    rm -f -- "$1.feeder"
}

# The details closed: no lines at all, so neither their title nor their room shows, and the key that shows them.
hide_details() {
    local label
    label=$(print_text menu.show_details)
    write_findings "$1.more" "$(jq -n -c --arg label "$label" '{details_label: $label, details: null}')"
}

# Keeps the last lines the steps printed beside the screen's values every second, while the details are open.
refresh_details() {
    local project lines label
    label=$(print_text menu.hide_details)
    while :; do
        # The settings appear only once a step writes them, so the project's name is read again each time.
        project=$(sed -n 's/^COMPOSE_PROJECT_NAME=//p' "$2/.env" 2> /dev/null || :)
        lines=$(print_detail_lines "${DETAILS_LOG:-$1.log}" "$project")
        write_findings "$1.more" "$(jq -n -c --argjson lines "${lines:-[]}" --arg label "$label" '{details_label: $label, details: $lines}')"
        sleep 1
    done
}

# The last 13 lines with words the steps printed, each as its source and its message: an image or container is the source of its
# own line, a build step is its service's, a network or volume is Compose's, and any other line stands alone; colour
# codes go and other text, Unicode too, stays.
print_detail_lines() {
    local escape
    escape=$(printf '\033')
    sed "s/${escape}\[[0-9;]*[A-Za-z]//g" "$1" 2> /dev/null | tr -d '\000-\010\013-\037\177' |
        grep -v '^[[:space:]]*$' | tail -n 13 |
        jq -R -s -c --arg project "$2" '[split("\n")[] | select(. != "")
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
    run_marked_steps "$1" "$2" > "$1.log" 2>&1 &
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
    jq -r 'to_entries | map(select(.key | startswith("step_"))) | map(select(.value == "Stopped")) | (first.key // "step_installing") | ltrimstr("step_")' "$1"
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
    jq -n --arg title "$1" --arg text "${2:-$(print_text menu.see_details)}" --arg hint "$3" \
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
    port=$(read_setting APP_PORT)
    is_port_taken "$port" || return 0
    port=$(find_free_port "$port")
    set_setting APP_PORT "$port"
    set_setting APP_URL "http://localhost:$port"
}

# The last screen says where the journal answers, what is left to do to reach it and where it is installed; O opens its
# setup page with the system's own opener. Keeps the choice about Docker's build cache, and clears the cache when chosen.
show_ready() {
    local release=$1 values
    values="$(install_progress_file).ready"
    jq -n --arg address "$2" --arg code "$(print_setup_code_line "$2")" --arg reach "$3" --arg place "$4" \
        '{setup_address: $address, setup_code: $code, reach: $reach, installed_in: $place}' > "$values"
    run_screen "$release/installer/menus/install-ready.json" "$values" || :
    jq -r '.build_cache // "keep"' "$values" > "$INSTALL_WORK/build-cache"
    rm -f -- "$values"
    [ "$(cat "$INSTALL_WORK/build-cache")" = clear ] || return 0
    clear_image_cache "$release" "${context:-}"
}

# Stores the choice about Docker's build cache as the journal's setting for its updates.
store_build_cache_choice() {
    run_in_app php artisan journal:build-cache "$(cat "$INSTALL_WORK/build-cache")" > /dev/null 2>&1 || :
}

# What the user still does to reach the journal: point a served domain at this server, send their proxy to the
# journal's port, or over SSH forward the port of an install at the machine itself; nothing when it is reached already.
remote_reach_line() {
    local port server domain
    domain=$(read_setting JOURNAL_DOMAIN)
    port=$(read_setting APP_PORT)
    if [ -n "$domain" ]; then
        host_points_here "$domain" || print_text menu.domain_not_here domain "$domain"
        return 0
    fi
    case "$1" in
        https://*)
            print_text menu.proxy_to_port port "$port"
            return 0
            ;;
    esac
    [ -n "${SSH_CONNECTION:-}" ] || return 0
    [ "$(read_setting JOURNAL_ON_SERVER)" != yes ] || return 0
    server=$(printf '%s\n' "$SSH_CONNECTION" | cut -d ' ' -f 3)
    print_text menu.ssh_tunnel port "$port" user "$(id -un)" server "$server"
}

# The steps of that function, with the screen told it may go on when they end, also when one failed.
run_marked_steps() {
    local status=0 INSTALL_PROGRESS_FILE=$1
    # A failing step ends its own shell, so the screen is still told to go on.
    ("$2") || status=$?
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
            | if $step == "finished" then . + {finished: "yes"}
              else .["step_" + $step] = "Running"
                | . + {current_step: $label, current_done: 0, current_total: null, current_started: $now}
              end
          end' "$1")
    write_findings "$1" "$found"
}

# How far the step in hand is: done of its total, which its bar shows as a percent.
mark_install_amount() {
    local found
    found=$(jq -c --argjson done "$2" --argjson total "$3" \
        '. + {current_done: $done, current_total: $total}' "$1")
    write_findings "$1" "$found"
}

quit_install() {
    print_text menu.quit >&2
    exit 1
}

# Looking at the requirements runs beside the screen and writes what it finds; the screen shows each as it comes, and
# goes on by itself once all are found. While Docker does not answer, it keeps asking.
inspect_machine() {
    local release=$1 port=$2 results inspector status=0
    results="$(dirname "$(print_location_file)")/install-requirements.json"
    write_findings "$results" '{}'
    inspect_requirements "$results" "$port" &
    inspector=$!
    # The screen stays until Enter once every check is done; Enter before that shows it again.
    while :; do
        run_one_screen "$release/installer/menus/install-requirements.json" "$results" < /dev/tty > /dev/null 2> /dev/tty || {
            status=$?
            break
        }
        [ "$(jq -r '.checked // ""' "$results")" = yes ] && break
    done
    kill "$inspector" 2> /dev/null
    rm -f -- "$results"
    return "$status"
}

# Each check in turn: running while it is looked at, then done or failed with what was found; those after it wait.
inspect_requirements() {
    local results=$1 port=$2 found
    found=$(jq -n --arg waiting "$(print_text menu.requirement_waiting)" \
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
    write_findings "$results" "$(printf '%s\n' "$found" | jq -c '. + {checked: "yes"}')"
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
    printf '%s\n' "$1" | jq -c --arg name "$2" --arg state "$3" --arg value "$4" '.["found_" + $name] = $value | .["state_" + $name] = $state'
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

check_address() {
    if is_port_taken "$1"; then print_result failed menu.requirement_in_use; else print_result done menu.requirement_free; fi
}

# What was found is written whole: beside the file, then moved over it.
write_findings() {
    printf '%s\n' "$2" > "$1.new" && mv "$1.new" "$1"
}

# The installer's place lies in the user's own state folder, outside every installation.
print_location_file() {
    local folder
    folder="${XDG_STATE_HOME:-$HOME/.local/state}/journal"
    mkdir -p "$folder" && chmod 700 "$folder"
    printf '%s\n' "$folder/install-place.json"
}

# The place is written whole: beside the saved one, then moved over it.
write_install_location() {
    local release=$1 saved=$2 before=null
    [ -s "$saved" ] && before=$(cat "$saved")
    jq -n --argjson saved "$before" --arg folder "$3" --arg address "$4" --arg name "$(propose_name)" --argjson answer "$5" \
        -f "$release/installer/install-state.jq" > "$saved.new" && mv "$saved.new" "$saved"
}

# Writes the note the location screen shows for the way users reach the journal: where to point a proxy, or where to
# point the domain the journal serves, the address as the screen's field holds it; none for the server's own address.
write_reach_note() {
    local reach domain note
    reach=$(jq -r '.reach // "address"' "$1")
    domain=$(jq -r '.domain // ""' "$1")
    case "$reach" in
        proxy) note=$(print_text menu.reach_note_proxy domain "$domain") ;;
        served) note=$(print_text menu.reach_note_served domain "$domain") ;;
        *) note= ;;
    esac
    jq --arg note "$note" '. + {reach_note: (if $note == "" then [] else [$note] end)}' "$1" > "$1.new" && mv "$1.new" "$1"
}

# A finished installation forgets the place, so a later run starts at the first screen.
clear_install_location() {
    rm -f -- "$(print_location_file)"
}
