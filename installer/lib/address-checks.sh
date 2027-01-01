# Whether a domain or a host leads to this machine.
# Sourced by install.sh through libraries.sh.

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
        HOME=/dev/null jq -r '.Answer[]? | select(.type == 1) | .data' 2> /dev/null || :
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

# The addresses this machine is reached at, besides the loopback ones, one a line: the one it goes out by first, as Docker
# gives a server a dozen of its own.
list_machine_addresses() {
    local first
    first=$(outgoing_address)
    [ -z "$first" ] || printf '%s\n' "$first"
    list_every_address | grep -vxF "${first:-none}" || :
}

# The address this machine goes out by, where the ip command says it.
outgoing_address() {
    local word is_next=no
    for word in $(PATH=$PATH:/sbin:/usr/sbin ip -4 route get 1.1.1.1 2> /dev/null); do
        [ "$is_next" = no ] || { printf '%s\n' "$word"; return; }
        [ "$word" != src ] || is_next=yes
    done
}

# Each address besides the loopback ones, one a line. A service of macOS starts without /sbin in its path, where
# ifconfig stands.
list_every_address() {
    if command -v hostname > /dev/null 2>&1 && hostname -I > /dev/null 2>&1; then
        hostname -I | tr ' ' '\n' | grep -v '^$' | grep -v '^127\.' | grep -v ':'
    else
        PATH=$PATH:/sbin:/usr/sbin ifconfig 2> /dev/null | inet_addresses
    fi
}

# The address of each inet line ifconfig wrote on standard input, besides the loopback ones.
inet_addresses() {
    local family address rest
    while read -r family address rest; do
        [ "$family" = inet ] || continue
        # Alpine writes the word before the address.
        address=${address#addr:}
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
