# Opens the separate HTTPS port only when the owner chose My network in Settings. It uses ports.sh and
# docker-doors.sh.

# The port machines connect to, and the last one tried while another journal on this machine has those before it.
FIRST_CONNECT_PORT=54719
LAST_CONNECT_PORT=54729

update_machine_network() {
    local folder=$1 updates=$2 mode=off ip port name certificate pin wanted bound timestamp
    report_machine_switch "$folder" "$updates"
    mode=$(read_taken "$folder" machine-network) || mode=off

    if [ "$mode" != network ]; then
        rm -f "$updates/machine-network-closed"
        close_machine_network "$folder" "$updates"
        return
    fi

    case "$(print_door_answer "$folder")" in
        silent) return 0 ;;
        closed)
            printf 'docker\n' > "$updates/machine-network-closed"
            close_machine_network "$folder" "$updates"
            return
            ;;
    esac
    rm -f "$updates/machine-network-closed"

    ip=$(machine_network_ip "$folder")
    if [ -z "$ip" ]; then
        close_machine_network "$folder" "$updates"
        return
    fi

    certificate=$folder/storage/connect-certificate
    prepare_machine_certificate "$certificate" || return 1
    port=$(choose_connect_port "$updates" "$ip") || return 1
    wanted="$ip $port $(mark_door "$folder" ConnectCaddyfile)"
    bound=$(cat "$updates/machine-network-bound" 2>/dev/null || :)

    if [ "$bound" != "$wanted" ] || ! machine_network_running "$folder"; then
        mkdir -p "$updates/network"
        (cd "$folder" && MACHINE_CONNECT_IPV4="$ip" MACHINE_CONNECT_PORT="$port" \
            docker compose up -d --no-deps --force-recreate machine-connect) || return 1
        printf '%s\n' "$port" > "$updates/machine-network-port"
        printf '%s\n' "$wanted" > "$updates/machine-network-bound"
    fi

    name=$(machine_network_name)
    timestamp=$(date +%s)
    pin=$(openssl x509 -in "$certificate/certificate.pem" -pubkey -noout | openssl pkey -pubin -outform DER |
        openssl dgst -sha256 -binary | openssl base64 -A) || return 1
    [ "${#pin}" -eq 44 ] || return 1
    HOME=/dev/null jq -nc --arg ip "$ip" --argjson port "$port" --arg name "$name" --arg pin "sha256//$pin" \
        --argjson reportedAt "$timestamp" '{ip: $ip, port: $port, name: $name, pin: $pin, reportedAt: $reportedAt}' \
        > "$updates/machine-network-report.new"
    mv -f "$updates/machine-network-report.new" "$updates/machine-network-report"
}

# Leaves what an owner chose where the door reads it.
report_machine_switch() {
    local mode
    mode=$(read_taken "$1" machine-network) || return 0
    mkdir -p "$2/network"
    write_changed_line "$2/network/machines" "$mode"
}

# The port of this journal, which stays the same as connected machines keep it; the first time the first one nothing
# listens on: choose_connect_port <updates folder> <address>
choose_connect_port() {
    local port=$FIRST_CONNECT_PORT
    if [ -s "$1/machine-network-port" ]; then
        cat "$1/machine-network-port"
        return
    fi
    # A door from before there were several ports has the first one.
    if [ ! -f "$1/machine-network-bound" ]; then
        while is_port_taken "$port" "$2"; do
            [ "$port" -lt "$LAST_CONNECT_PORT" ] || return 1
            port=$((port + 1))
        done
    fi
    printf '%s\n' "$port"
}

machine_network_ip() {
    . "$1/installer/lib/address-checks.sh"
    local candidate
    for candidate in $(list_machine_addresses); do
        case "$candidate" in
            10.*|192.168.*|172.1[6-9].*|172.2[0-9].*|172.3[01].*) printf '%s\n' "$candidate"; return ;;
        esac
    done
}

machine_network_name() {
    local name
    name=$(scutil --get LocalHostName 2>/dev/null || hostname -s 2>/dev/null) || return 0
    case "$name" in ''|*[!0-9A-Za-z-]*) return 0 ;; esac
    printf '%s.local\n' "$name"
}

prepare_machine_certificate() {
    local folder=$1 lock
    if [ -s "$folder/certificate.pem" ] && [ -s "$folder/key.pem" ]; then
        return 0
    fi

    (
        umask 077
        mkdir -p "$folder"
        lock=$folder/generating
        mkdir "$lock" || exit 1
        trap 'rm -f "$lock/key.pem" "$lock/certificate.pem"; rmdir "$lock"' 0
        openssl ecparam -name prime256v1 -genkey -noout -out "$lock/key.pem" || exit 1
        openssl req -new -x509 -key "$lock/key.pem" -days 3650 \
            -subj '/CN=Journal Connect' -out "$lock/certificate.pem" || exit 1
        mv -f "$lock/key.pem" "$folder/key.pem"
        mv -f "$lock/certificate.pem" "$folder/certificate.pem"
    )
}

# A mark for what a door runs on, the compose files and its own Caddyfile, so it is made anew once an update changed one.
mark_door() {
    cat "$1"/compose*.yaml "$1/.docker/web/$2" 2> /dev/null | cksum | cut -d ' ' -f 1
}

machine_network_running() {
    local container
    container=$(cd "$1" && docker compose ps --status running -q machine-connect) || return 1
    [ -n "$container" ]
}

close_machine_network() {
    local folder=$1 updates=$2
    [ -f "$updates/machine-network-bound" ] || return 0
    (cd "$folder" && docker compose --profile machine-connect stop machine-connect) || return 1
    rm -f "$updates/machine-network-bound" "$updates/machine-network-report"
}
