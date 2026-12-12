#!/bin/sh
# Reads installation health and provisions the owner through the installed runtime.
set -eu

main() {
    local mode name base
    [ "$#" -ge 2 ] || exit 64
    PATH=/usr/bin:/bin
    export PATH
    umask 077
    CDPATH=
    base=$(cd -P "$(dirname "$0")" && pwd)
    . "$base/lib/actions.sh"
    mode=$1
    case "$mode" in
        wait) [ "$#" -eq 2 ] || exit 64 ;;
        provision-owner) [ "$#" -eq 3 ] || exit 64; name=$3 ;;
        *) exit 64 ;;
    esac
    open_reservation "$2" run_installation_control
}

run_installation_control() {
    require_ready_generation
    require_private_script "$base/control.sh"
    case "$mode" in
        wait) wait_for_release ;;
        provision-owner) provision_owner ;;
    esac
}

wait_for_release() {
    local waited=0 status
    while [ "$waited" -lt 3600 ]; do
        if [ -f "$state/healthy" ] && [ -f "$state/installed-commit" ]; then
            [ "$(read_setting "$state/healthy")" = "$(read_setting "$state/installed-commit")" ] && return
        fi
        if [ -f "$state/status" ]; then
            status=$(read_setting "$state/status")
            case "$status" in *-recovery-required | spec-mismatch | engine-mismatch) refuse 'The installation needs recovery.' ;; esac
            printf '%s\n' "$status"
        fi
        sleep 5
        waited=$((waited + 5))
    done
    refuse 'The installation did not reach a healthy release.'
}

provision_owner() (
    local specification compose_env project_folder override= accounts
    [ "$(read_setting "$state/layout")" = fresh ] || refuse 'The installation already has an owner.'
    [ ! -e "$state/owner-provisioned" ] || refuse 'The installation already has an owner.'
    [ "$(read_setting "$state/healthy")" = "$(read_setting "$state/installed-commit")" ] ||
        refuse 'The host has no healthy release.'
    specification=$state/serving-spec
    require_private_file "$specification"
    compose_env=$base/runtime.env
    project_folder=$instance
    . "$base/lib/runtime.sh"
    . "$base/lib/release.sh"
    mkdir "$reservation/provisioning" || exit 75
    trap 'rmdir "$reservation/provisioning"' 0
    trap 'exit 1' HUP INT TERM
    accounts=$(read_database 'SELECT count(*) FROM users') || return
    case "$accounts" in
        0) ;;
        '' | *[!0-9]*) refuse 'The installation owner could not be verified.' ;;
        *) refuse 'The installation already has an account.' ;;
    esac
    runtime_compose exec -T app php artisan access:owner-provision --name="$name" || return
    write_checkpoint owner-provisioned "$(read_setting "$state/installed-commit")"
)

main "$@"
