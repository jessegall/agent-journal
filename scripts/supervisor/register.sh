#!/bin/sh
# Registers an installed supervisor in the owner's service manager.
set -eu

main() (
    [ "$#" -eq 2 ] || exit 64
    PATH=/usr/bin:/bin
    export PATH
    umask 077
    base=$(CDPATH= cd -P "$(dirname "$0")" && pwd)
    . "$base/actions.sh"
    read_reservation "$1"
    require_ready_generation
    require_private_script "$base/register.sh"
    owner_home=$(read_setting "$instance/home")
    require_trusted_ancestors "$owner_home"

    if [ "$2" = foreground ]; then
        exec "$base/run.sh" "$reservation"
    fi

    mkdir "$reservation/registration" || exit 75
    trap 'rmdir "$reservation/registration"' 0
    trap 'exit 1' HUP INT TERM
    manager=$(read_setting "$instance/manager")
    require_executable "$manager"

    case "$2" in
        systemd) register_systemd ;;
        launchd) register_launchd ;;
        *) exit 64 ;;
    esac

    wait_heartbeat
)

register_systemd() {
    local service folder destination inspection
    service=journal-supervisor-$instance_id.service
    folder=$owner_home/.config/systemd/user
    destination=$folder/$service
    check_linger
    inspection=$("$manager" --user show "$service" \
        --property=LoadState,ActiveState,UnitFileState,FragmentPath,DropInPaths) || refuse 'The systemd user bus is unavailable.'
    if printf '%s\n' "$inspection" | awk '/^DropInPaths=.+/ { found=1 } END { exit !found }'; then
        refuse 'The supervisor unit has an unexpected drop-in.'
    fi
    case "$inspection" in
        *LoadState=masked* | *UnitFileState=masked* | *UnitFileState=disabled*)
            refuse 'The supervisor unit is explicitly disabled.'
            ;;
        *LoadState=loaded*)
            printf '%s\n' "$inspection" | awk -v expected="FragmentPath=$destination" '$0 == expected { found=1 } END { exit !found }' || \
                refuse 'The loaded supervisor unit belongs to another installation.'
            [ -f "$destination" ] || refuse 'The loaded supervisor unit has no installed definition.'
            ;;
        *LoadState=not-found*) ;;
        *) refuse 'The systemd user unit could not be identified.' ;;
    esac

    prepare_folder "$folder"
    install_definition systemd "$destination"
    case "$inspection" in
        *ActiveState=active*) ;;
        *)
            "$manager" --user daemon-reload
            "$manager" --user enable --now "$service"
            ;;
    esac
    "$manager" --user is-active --quiet "$service"
}

check_linger() {
    local linger login_manager
    linger=$(read_setting "$instance/linger")
    case "$linger" in
        no) return ;;
        yes)
            login_manager=$(read_setting "$instance/login-manager")
            require_executable "$login_manager"
            [ "$("$login_manager" show-user "$owner" --property=Linger --value)" = yes ] || \
                refuse 'Pre-login operation requires linger enabled by the owner.'
            ;;
        *) refuse 'The linger setting is invalid.' ;;
    esac
}

register_launchd() {
    local label domain folder destination disabled inspection
    label=org.agent-journal.supervisor.$instance_id
    domain=gui/$owner
    folder=$owner_home/Library/LaunchAgents
    destination=$folder/$label.plist
    "$manager" print "$domain" >/dev/null || refuse 'The launchd GUI domain is unavailable.'
    disabled=$("$manager" print-disabled "$domain") || refuse 'The launchd enablement state is unavailable.'
    if printf '%s\n' "$disabled" | awk -v label="\"$label\"" '$1 == label && $3 == "disabled" { found=1 } END { exit !found }'; then
        refuse 'The supervisor launch agent is explicitly disabled.'
    fi

    prepare_folder "$folder"
    if inspection=$("$manager" print "$domain/$label" 2>/dev/null); then
        [ -f "$destination" ] || refuse 'The loaded launch agent has no installed definition.'
        check_launch_agent "$inspection" "$destination"
        install_definition launchd "$destination"
    else
        install_definition launchd "$destination"
        "$manager" bootstrap "$domain" "$destination"
        inspection=$("$manager" print "$domain/$label")
        check_launch_agent "$inspection" "$destination"
    fi
}

check_launch_agent() {
    printf '%s\n' "$1" | EXPECTED_PLIST=$2 EXPECTED_EXECUTABLE=$base/run.sh EXPECTED_RESERVATION=$reservation awk '
        { sub(/^[[:space:]]+/, "") }
        $0 == "path = " ENVIRON["EXPECTED_PLIST"] { has_path=1 }
        $0 == "program = " ENVIRON["EXPECTED_EXECUTABLE"] { has_program=1 }
        $0 == "arguments = {" { in_arguments=1; next }
        in_arguments && $0 == "}" { in_arguments=0; next }
        in_arguments { arguments[++count]=$0 }
        END {
            exit !(has_path && has_program && count == 2 &&
                arguments[1] == ENVIRON["EXPECTED_EXECUTABLE"] && arguments[2] == ENVIRON["EXPECTED_RESERVATION"])
        }
    ' || refuse 'The loaded launch agent does not match the installed executable and reservation.'
}

prepare_folder() {
    local folder=$1
    if [ ! -e "$folder" ]; then
        prepare_folder "$(dirname "$folder")"
        mkdir "$folder"
    fi
    require_trusted_ancestors "$folder"
}

install_definition() {
    local mode=$1 destination=$2 rendered
    rendered=$(render_definition "$mode")
    if [ -e "$destination" ] || [ -L "$destination" ]; then
        [ "$(read_setting "$destination")" = "$rendered" ] || refuse 'The manager definition differs from the enrolled one.'
        return
    fi

    printf '%s\n' "$rendered" > "$destination.new.$$"
    mv -f "$destination.new.$$" "$destination"
}

render_definition() {
    local executable=$base/run.sh rendered_executable rendered_reservation template definition
    case "$executable$reservation" in *[[:cntrl:]]*) refuse 'A manager path contains a control character.' ;; esac

    case "$1" in
        systemd)
            template=journal-supervisor.service.in
            rendered_executable=$(escape_systemd "$executable")
            rendered_reservation=$(escape_systemd "$reservation")
            ;;
        launchd)
            template=journal-supervisor.plist.in
            rendered_executable=$(escape_xml "$executable")
            rendered_reservation=$(escape_xml "$reservation")
            ;;
    esac

    definition=$(read_setting "$base/$template")
    printf '%s\n' "$definition" | SUPERVISOR_EXECUTABLE=$rendered_executable \
        SUPERVISOR_RESERVATION=$rendered_reservation SUPERVISOR_ID=$instance_id awk '
        {
            remaining=$0
            while (match(remaining, /@(EXECUTABLE|RESERVATION|ID)@/)) {
                name=substr(remaining, RSTART + 1, RLENGTH - 2)
                printf "%s%s", substr(remaining, 1, RSTART - 1), ENVIRON["SUPERVISOR_" name]
                remaining=substr(remaining, RSTART + RLENGTH)
            }
            print remaining
        }
    '
}

escape_systemd() {
    printf '%s' "$1" | sed 's/[\\"]/\\&/g; s/%/%%/g; s/\$/$$/g'
}

escape_xml() {
    printf '%s' "$1" | sed 's/\&/\&amp;/g; s/</\&lt;/g; s/>/\&gt;/g; s/"/\&quot;/g'
}

wait_heartbeat() {
    local attempt=0
    until matching_heartbeat; do
        [ "$attempt" -lt 20 ] || refuse 'The registered supervisor did not publish its heartbeat.'
        sleep 1
        attempt=$((attempt + 1))
    done
}

matching_heartbeat() {
    local now
    [ -f "$state/heartbeat" ] || return 1
    [ "$(read_setting "$state/status")" = dormant ] || return 1
    now=$(date +%s)
    read_setting "$state/heartbeat" | EXPECTED_RESERVATION=$reservation EXPECTED_GENERATION=$generation \
        EXPECTED_ENGINE=$engine awk -v now="$now" '
        NR == 1 { reservation_ok = $0 == ENVIRON["EXPECTED_RESERVATION"] }
        NR == 2 { generation_ok = $0 == ENVIRON["EXPECTED_GENERATION"] }
        NR == 3 { engine_ok = $0 == ENVIRON["EXPECTED_ENGINE"] }
        NR == 4 { fresh = $0 ~ /^[0-9]+$/ && $0 <= now && now - $0 <= 20 }
        END { exit !(NR == 4 && reservation_ok && generation_ok && engine_ok && fresh) }
    '
}

main "$@"
