# The screens on which the user chooses where the journal comes: the machine, who reaches it, its address and its name.
# Sourced by install.sh through libraries.sh.

# Asks whether the journal runs on this machine or on a server, and keeps the answer with the address it offers: this
# machine's localhost, or the server's own address; ends with 2 on Esc, and with 1 on Esc at a question after it.
choose_machine() {
    local release=$1 port=${3##*:} saved machine_type
    saved=$(print_location_file)
    write_install_location "$release" "$saved" "$2" "$3" null
    write_cluster_lines "$saved"
    run_screen_alone "$release/installer/menus/install-where.json" "$saved" || return 2
    machine_type=$(HOME=/dev/null jq -r '.place // "machine"' "$saved")
    if [ "$machine_type" = cluster ]; then
        run_screen_alone "$release/installer/menus/install-cluster.json" "$saved" || return 1
    fi
    choose_sharing "$release" "$machine_type" "$saved" || return 1
    HOME=/dev/null jq --arg address "$(offered_host "$machine_type"):$port" '. + {address: $address}' "$saved" > "$saved.new" &&
        mv "$saved.new" "$saved"
}

# Writes the cluster the checks found for the screens that name it and the namespace the journal gets there; without one
# the choice of a cluster does not show.
write_cluster_lines() {
    local context
    context=$(cat "$INSTALL_WORK/cluster" 2> /dev/null || :)
    HOME=/dev/null jq --arg cluster "$context" --arg cluster_line "$(print_text menu.cluster_named context "$context")" \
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
    HOME=/dev/null jq '. + {bridge: "off"}' "$3" > "$3.new" && mv "$3.new" "$3"
    choose_reach "$1" "$3"
}

# Asks how users reach the journal on a server, and the domain for the two ways that use one; ends with 1 on Esc.
choose_reach() {
    local reach
    run_screen_alone "$1/installer/menus/install-reach.json" "$2" || return 1
    reach=$(HOME=/dev/null jq -r '.reach // "address"' "$2")
    [ "$reach" = address ] && return 0
    choose_domain "$1" "$2" "$reach"
}

# Asks the domain until the way chosen can use it: a host name, and for a domain the journal serves on a server, ports
# 80 and 443 free there.
choose_domain() {
    local domain refusal way=$3
    # A cluster has its own entrance on those ports.
    [ "$(HOME=/dev/null jq -r '.place' "$2")" != cluster ] || way=proxy
    while :; do
        run_screen_alone "$1/installer/menus/install-domain.json" "$2" || return 1
        domain=$(host_of_address "$(HOME=/dev/null jq -r '.domain // ""' "$2.typed")")
        refusal=$(print_domain_refusal "$domain" "$way")
        if [ -z "$refusal" ]; then
            HOME=/dev/null jq --arg domain "$domain" '. + {domain: $domain, domain_error: ""}' "$2" > "$2.new" && mv "$2.new" "$2"
            await_domain_here "$1" "$2" "$domain" && return 0
            continue
        fi
        HOME=/dev/null jq --arg refusal "$refusal" '. + {domain_error: $refusal}' "$2" > "$2.new" && mv "$2.new" "$2"
    done
}

# Goes on once the domain points at this server, as the server's own resolver or a public one says; until then shows
# where it points and the record to make, and goes on when the user chooses to anyway, as behind a proxy. Ends with 1
# when the user goes back to change the domain.
await_domain_here() {
    local release=$1 state=$2 domain=$3 pointed status
    while ! domain_points_here "$domain"; do
        pointed=$(list_domain_addresses "$domain" | tr '\n' ' ' | sed 's/ $//; s/ /, /g')
        HOME=/dev/null jq --arg check "$(print_domain_check "$domain" "$pointed")" \
            --arg record "$(print_text menu.domain_record domain "$domain" address "$(list_machine_addresses | head -n 1)")" \
            '. + {domain_check: $check, domain_record: $record, domain_answer: ""}' "$state" > "$state.new" &&
            mv "$state.new" "$state"
        status=0
        run_screen_alone "$release/installer/menus/install-domain-check.json" "$state" || status=$?
        [ "$status" -eq 0 ] || return 1
        [ "$(HOME=/dev/null jq -r '.domain_answer // ""' "$state")" != anyway ] || return 0
    done
}

# Asks where the journal goes until the folder chosen is free, and prints the place as name=value lines; ends with 1 on
# Esc. A cluster has no folder to ask for.
choose_install_location() {
    local release=$1 folder=$2 address=$3 location chosen status saved
    saved=$(print_location_file)
    if [ "$(HOME=/dev/null jq -r '.place' "$saved")" = cluster ]; then
        HOME=/dev/null jq -r -f "$release/installer/install-answers.jq" "$saved"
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
    HOME=/dev/null jq -r -f "$release/installer/install-answers.jq" "$saved"
}

# Checks the address typed for the journal in that folder and keeps what is wrong with it for the next showing of the screen, beside what was typed;
# ends with 1 when something is wrong.
keep_address_error() {
    local error saved found
    error=$(address_error_of "$1" "$2")
    [ -n "$error" ] || return 0
    saved=$(print_location_file)
    found=$(HOME=/dev/null jq -c --arg error "$error" '. + {screen: "install-location", address_error: $error}' "$saved")
    write_findings "$saved" "$found"
    return 1
}

# Checks the name typed and keeps what is wrong with it for the next showing of the screen; ends with 1 when it is wrong.
keep_name_error() {
    local error saved found
    error=$(name_error_of "$1")
    [ -n "$error" ] || return 0
    saved=$(print_location_file)
    found=$(HOME=/dev/null jq -c --arg error "$error" '. + {screen: "install-location", name_error: $error}' "$saved")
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
    machine_type=$(HOME=/dev/null jq -r '.place // "machine"' "$(print_location_file)" 2> /dev/null)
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
