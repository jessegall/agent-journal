#!/bin/sh
# Checks the authorized scratch manager, bind identity and attached lock lifetime.
set -eu

main() {
    local base
    [ "$#" -eq 1 ] || exit 64
    PATH=/usr/bin:/bin
    export PATH
    umask 077
    CDPATH=
    base=$(cd -P "$(dirname "$0")" && pwd)
    . "$base/lib/actions.sh"
    open_reservation "$1" qualify_runtime
}

qualify_runtime() {
    case "$project" in journal-suite-?*) ;; *) exit 78 ;; esac
    [ "$(read_setting "$state/layout")" = fresh ] || exit 78
    require_ready_generation
    require_private_script "$base/qualify.sh"
    restart_registration
    qualify_lock
}

restart_registration() {
    local command old_writer attempts=0
    command=$(read_setting "$instance/init-system")
    require_executable "$command"
    old_writer=$(read_setting "$state/heartbeat")
    case "$(uname -s)" in
        Linux) "$command" --user restart "journal-supervisor-$instance_id.service" ;;
        Darwin) "$command" kickstart -k "gui/$owner/org.agent-journal.supervisor.$instance_id" ;;
        *) exit 78 ;;
    esac
    while [ "$attempts" -lt 30 ]; do
        if [ -f "$state/heartbeat" ] && [ "$(read_setting "$state/heartbeat")" != "$old_writer" ]; then
            return
        fi
        sleep 1
        attempts=$((attempts + 1))
    done
    refuse 'The scratch service did not publish a new heartbeat after restart.'
}

qualify_lock() (
    local specification=$state/serving-spec compose_env=$base/runtime.env project_folder=$instance override=
    local lock=$instance/export-lock flock identity mounted pipe launcher folder attempts=0
    . "$base/lib/runtime.sh"
    . "$base/lib/exports.sh"
    require_private_file "$lock"
    require_private_file "$specification"
    flock=$(read_setting "$instance/flock")
    require_executable "$flock"
    identity=$(read_file_identity "$lock")
    mounted=$(runtime_compose exec -T app stat -c '%d:%i' /run/journal-cutover/lock)
    [ "$mounted" = "$identity" ] || refuse 'The scratch bind does not preserve inode identity.'
    folder=$(mktemp -d "$instance/.qualification.XXXXXXXX")
    pipe=$folder/release
    mkfifo "$pipe"
    exec 8<> "$pipe"
    runtime_compose run --rm --no-deps -T app sh -ec '
        exec 9< /run/journal-cutover/lock
        flock -s 9
        printf "%s\n" locked
        read -r release
    ' <&8 > "$folder/launch" &
    launcher=$!
    trap 'printf "%s\n" release >&8; wait "$launcher"; rm -rf "$folder"' 0
    trap 'exit 1' HUP INT TERM
    while [ "$attempts" -lt 30 ] && [ ! -s "$folder/launch" ]; do
        sleep 1
        attempts=$((attempts + 1))
    done
    [ "$(cat "$folder/launch")" = locked ] || refuse 'The attached scratch launch did not report a shared lock.'
    exec 9< "$lock"
    if "$flock" -x -n 9; then
        refuse 'The host writer acquired the inode during the attached scratch launch.'
    fi
    printf '%s\n' release >&8
    wait "$launcher"
    "$flock" -x -n 9
    printf '%s\n' 'The scratch service restart, bind identity and attached lock checks passed.'
)

main "$@"
