#!/bin/sh
# Switches on the proxy of the demos where its port is free. Sourced after settings.sh and ports.sh.

DEMOS_PORT=54720

# Has Compose start the proxy with the other services. A port that is taken, or a machine without the second loopback
# address, leaves it out, so the journal still starts; a demo's page then says its address cannot be reached.
switch_demos_on() {
    local profiles
    profiles=$(read_setting COMPOSE_PROFILES)
    case ",$profiles," in
        *,demos,*) return 0 ;;
    esac
    ! is_port_taken "$DEMOS_PORT" || return 0
    ! is_port_taken "$DEMOS_PORT" '[::1]' || return 0
    has_second_loopback || return 0
    set_setting COMPOSE_PROFILES "${profiles:+$profiles,}demos"
}

# Makes the folder of the sockets of demos, as the proxy mounts it alone and Docker mounts no folder that is missing:
#   prepare_demo_sockets <compose command>
prepare_demo_sockets() {
    "$@" run --rm --no-deps -T queue mkdir -p /srv/journal/driver-stdio/demo-sockets < /dev/null
}

# Whether the machine has the loopback address ::1; only a Linux with IPv6 switched off has not.
has_second_loopback() {
    local off=0
    [ ! -r /proc/sys/net/ipv6/conf/lo/disable_ipv6 ] || read -r off < /proc/sys/net/ipv6/conf/lo/disable_ipv6
    [ "$off" != 1 ]
}
