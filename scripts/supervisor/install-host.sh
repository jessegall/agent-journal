#!/bin/sh
# Enrolls one owner-reviewed installation before starting its supervisor.
set -eu

main() {
    local request mode source owner home registry installation policy docker endpoint docker_config
    local project engine identity reservation instance instance_id generation base state writer recovery
    local service_registration init_system login_service linger credential_volume
    [ "$#" -eq 2 ] || exit 64
    mode=$1
    request=$2
    case "$mode" in inspect | enroll | install | activate) ;; *) exit 64 ;; esac
    PATH=/usr/bin:/bin
    export PATH
    umask 077
    CDPATH=
    source=$(cd -P "$(dirname "$0")" && pwd)
    . "$source/lib/actions.sh"
    . "$source/lib/enrollment.sh"
    . "$source/lib/adoption.sh"
    . "$source/lib/runtime.sh"
    owner=$(id -u)
    require_private_folder "$request"
    require_trusted_ancestors "$request"
    home=$(read_setting "$request/home")
    registry=$(read_setting "$request/registry")
    installation=$(read_setting "$request/installation")
    policy=$(read_setting "$request/policy")
    docker=$(read_setting "$request/docker")
    endpoint=$(read_setting "$request/endpoint")
    docker_config=$(read_setting "$request/docker-config")
    project=$(read_setting "$request/project")
    generation=$(read_setting "$request/generation")
    service_registration=$(read_setting "$request/manager")
    linger=$(read_setting "$request/linger")
    credential_volume=$(read_setting "$policy/credential-volume")
    if [ "$service_registration" != foreground ]; then
        init_system=$(read_setting "$request/init-system")
    fi
    if [ "$service_registration" = systemd ] && [ "$linger" = yes ]; then
        login_service=$(read_setting "$request/login-service")
    fi
    verify_request
    engine=$(read_engine)
    identity=$(hash_reservation)
    reservation=$registry/$identity
    if [ "$mode" = inspect ]; then
        inspect_enrollment
        return
    fi
    instance_id=$(claim_reservation)
    instance=$home/.local/share/agent-journal-host/instances/$instance_id
    state=$instance/state
    base=$instance/policy/$generation
    recovery=$home/.local/share/agent-journal-recovery/$instance_id
    [ "$(read_setting "$reservation/instance")" = "$instance" ] || refuse 'The enrolled instance folder changed.'
    if [ "$mode" = activate ] && [ -f "$state/runtime-ready" ]; then
        register_active_runtime
        return
    fi
    writer=$reservation/writer
    claim_writer
    initialize_instance
    endpoint=$(read_setting "$instance/endpoint")
    docker_config=$instance/docker-config
    [ "$(read_engine)" = "$engine" ] || refuse 'The enrolled endpoint changed.'
    install_policy
    verify_service_registration
    resume_enrollment
    if [ "$mode" = activate ]; then
        . "$base/lib/cutover.sh"
        activate_runtime
    fi
    release_writer
    trap - 0 HUP INT TERM
    case "$mode" in
        install) "$base/register.sh" "$reservation" "$service_registration" ;;
        activate)
            "$base/register.sh" "$reservation" "$service_registration" >&2
            printf '%s\n' "$reservation"
            ;;
        enroll) printf '%s\n' "$reservation" ;;
    esac
}

register_active_runtime() {
    require_private_folder "$instance"
    require_trusted_ancestors "$instance"
    require_private_folder "$base"
    require_private_folder "$state"
    require_ready_generation
    [ "$(read_setting "$instance/installation")" = "$installation" ] || refuse 'The enrolled checkout changed.'
    [ "$(read_setting "$state/runtime-ready")" = "$generation:$engine" ] || refuse 'The runtime generation changed.'
    require_private_script "$base/register.sh"
    "$base/register.sh" "$reservation" "$service_registration" >&2
    printf '%s\n' "$reservation"
}

main "$@"
