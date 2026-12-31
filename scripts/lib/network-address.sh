# Opens the journal's pages on the home network as journal.local, unless an owner switched that off.
# It uses docker-doors.sh.

# What stays on the host stands in storage/network-address: the certificate, who announces the name and what is open.
update_network_address() {
    local folder=$1 network=$2/network kept=$1/storage/network-address mode=off ip name wanted opened
    report_network_switch "$folder" "$2" || return 1
    mode=$(read_request "$network/switch" on off) || mode=off
    ip=$(machine_network_ip "$folder")

    if [ "$mode" != on ] || [ -z "$ip" ]; then
        close_network_address "$folder" "$network" "$kept"
        return
    fi

    case "$(print_door_answer "$folder")" in
        silent) return 0 ;;
        closed)
            [ ! -f "$kept/opened" ] || close_network_address "$folder" "$network" "$kept" || return 1
            report_network_address "$network" docker
            return
            ;;
    esac

    mkdir -p "$kept"
    if is_another_journal_open "$kept"; then
        report_network_address "$network" journal
        return 0
    fi
    name=$(choose_network_name "$kept" "$ip")
    prepare_network_certificate "$kept" "$name" || return 1
    wanted="$ip $name $(mark_door "$folder" NetworkCaddyfile)"
    opened=$(cat "$kept/opened" 2> /dev/null || :)

    if [ "$opened" != "$wanted" ] || ! is_network_door_running "$folder"; then
        ! is_network_door_refused "$kept" || return 0
        if ! open_network_door "$folder" "$ip"; then
            stop_announcing "$kept"
            date +%s > "$kept/refused"
            report_network_address "$network" ports
            return 1
        fi
        rm -f "$kept/refused"
        printf '%s\n' "$wanted" > "$kept/opened"
    fi

    announce_network_name "$kept" "$name" "$ip" || return 1
    cp "$kept/certificate.pem" "$network/certificate.pem" && chmod 644 "$network/certificate.pem"
    report_network_address "$network" "https://$name"
}

# Leaves what an owner chose where the door reads it. A journal nobody chose for yet is open, so one that was just
# installed is on the network at once; one with an address on the internet has no such switch.
report_network_switch() {
    local folder=$1 updates=$2 mode
    mode=$(read_taken "$folder" network-switch) ||
        case "$(read_setting APP_URL "$folder")" in
            http://*) mode=on ;;
            *) return 0 ;;
        esac
    mkdir -p "$updates/network"
    write_changed_line "$updates/network/switch" "$mode"
}

# Takes both network switches and copies them where the doors read them, for the times no rounds run, so that closing an
# address holds within seconds; a journal in a cluster has neither.
follow_network_switches() {
    ! is_cluster_folder "$1" || return 0
    take_requests "$1" "$2" network-switch machine-network
    report_network_switch "$1" "$2" || :
    report_machine_switch "$1" "$2"
}

# Whether a program announces the pages of another journal on this machine, which has one port for them:
# is_another_journal_open <folder of what stays on the host>
is_another_journal_open() {
    local own=
    [ ! -r "$1/announcer" ] || read -r own _ < "$1/announcer" || :
    ps -A -ww -o pid= -o args= 2> /dev/null | sed "s/^ *//; /^${own:-none} /d" |
        grep -Eq '^[0-9]+ ([^ ]*/)?(dns-sd -P Journal _https\._tcp|avahi-publish -a -R journal(-[0-9])?\.local) '
}

# The first of journal.local, journal-2.local and so on that no other machine answers to; the one announced now stays.
choose_network_name() {
    local kept=$1 ip=$2 name number=1 holder
    name=$(announced_network_name "$kept" "$ip")
    if [ -n "$name" ]; then
        printf '%s\n' "$name"
        return
    fi

    name=journal.local
    while [ "$number" -lt 9 ]; do
        holder=$(find_network_name "$name")
        [ -n "$holder" ] && [ "$holder" != "$ip" ] || break
        number=$((number + 1))
        name=journal-$number.local
    done
    printf '%s\n' "$name"
}

# The address on the network a name leads to; nothing when nobody answers to it.
find_network_name() {
    if command -v dscacheutil > /dev/null 2>&1; then
        dscacheutil -q host -a name "$1" | sed -n 's/^ip_address: //p' | sed -n 1p
    elif command -v avahi-resolve-host-name > /dev/null 2>&1; then
        avahi-resolve-host-name -4 "$1" 2> /dev/null | cut -f2
    fi
}

# Keeps a program running that answers for the name, as a name on the network lasts only as long as somebody does.
announce_network_name() {
    local kept=$1 name=$2 ip=$3
    [ "$(announced_network_name "$kept" "$ip")" != "$name" ] || return 0
    stop_announcing "$kept"

    if command -v dns-sd > /dev/null 2>&1; then
        dns-sd -P Journal _https._tcp local 443 "$name" "$ip" > /dev/null 2>&1 &
    elif command -v avahi-publish > /dev/null 2>&1; then
        avahi-publish -a -R "$name" "$ip" > /dev/null 2>&1 &
    else
        return 1
    fi
    printf '%s %s %s\n' "$!" "$name" "$ip" > "$kept/announcer"
}

# The name announced now for the address; nothing when its program ended.
announced_network_name() {
    local pid name ip
    [ -r "$1/announcer" ] && read -r pid name ip < "$1/announcer" || return 0
    if [ "$ip" = "$2" ] && is_announcing "$pid" "$name"; then
        printf '%s\n' "$name"
    fi
}

# Whether the process is the one that announces the name, and no other that got its number since.
is_announcing() {
    case "$(ps -p "$1" -o args= 2> /dev/null)" in
        *dns-sd*" $2 "* | *avahi-publish*" $2 "*) return 0 ;;
    esac
    return 1
}

stop_announcing() {
    local pid name ip
    [ -r "$1/announcer" ] && read -r pid name ip < "$1/announcer" || return 0
    ! is_announcing "$pid" "$name" || kill "$pid"
    rm -f "$1/announcer"
}

# A certificate for the name, which a browser asks about once. It is made anew for another name and before it ends.
prepare_network_certificate() {
    local kept=$1 name=$2
    # The number is that of the certificate's own form: another form makes it anew.
    if [ "$(cat "$kept/certified" 2> /dev/null)" = "$name 2" ] &&
        openssl x509 -in "$kept/certificate.pem" -noout -checkend 604800 > /dev/null 2>&1; then
        return 0
    fi

    (
        umask 077
        openssl ecparam -name prime256v1 -genkey -noout -out "$kept/key.new" || exit 1
        print_certificate_form "$name" > "$kept/form"
        openssl req -new -x509 -key "$kept/key.new" -days 800 -config "$kept/form" \
            -out "$kept/certificate.new" || exit 1
        mv -f "$kept/key.new" "$kept/key.pem"
        mv -f "$kept/certificate.new" "$kept/certificate.pem"
    ) || return 1
    rm -f "$kept/opened"
    printf '%s\n' "$name 2" > "$kept/certified"
}

# What the certificate says: good for a page under this one name, and never to vouch for another certificate.
print_certificate_form() {
    cat << FORM
[req]
prompt = no
distinguished_name = name
x509_extensions = page
[name]
CN = $1
[page]
subjectAltName = DNS:$1
basicConstraints = critical, CA:FALSE
keyUsage = critical, digitalSignature
extendedKeyUsage = serverAuth
FORM
}

open_network_door() {
    (
        cd "$1" || exit 1
        NETWORK_ADDRESS_IPV4="$2" docker compose up -d --no-deps --force-recreate network-door && exit 0
        docker compose --profile network-door rm --stop --force network-door
        exit 1
    )
}

# Whether another program had the ports less than ten minutes ago, as a try each round would keep Docker busy.
is_network_door_refused() {
    local refused
    refused=$(cat "$1/refused" 2> /dev/null) || return 1
    [ $(($(date +%s) - refused)) -lt 600 ]
}

is_network_door_running() {
    local container
    container=$(cd "$1" && docker compose ps --status running -q network-door) || return 1
    [ -n "$container" ]
}

# Leaves the address, or the word for what is in its way, where the journal reads it.
report_network_address() {
    printf '%s\n' "$2" > "$1/address.new"
    mv -f "$1/address.new" "$1/address"
}

close_network_address() {
    local folder=$1 network=$2 kept=$3
    stop_announcing "$kept"
    rm -f "$network/address" "$network/certificate.pem" "$kept/refused"
    [ -f "$kept/opened" ] || return 0
    (cd "$folder" && docker compose --profile network-door stop network-door) || return 1
    rm -f "$kept/opened"
}
