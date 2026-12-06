#!/bin/sh
# Enables the reviewed runtime after the enrollment receipt is durable.

activate_runtime() {
    local git_executable
    [ "$service_registration" != foreground ] || refuse 'Use the explicit foreground runner for an unmanaged installation.'
    [ -d "$base/builds" ] || refuse 'The reviewed policy has no build recipes.'
    require_private_folder "$base/builds"
    git_executable=$(read_setting "$base/git")
    require_executable "$git_executable"
    private_write "$instance/git" "$git_executable"
    require_ready_generation
    if [ "$(read_setting "$state/installed-commit")" = empty ]; then
        prepare_fresh_release
    fi
    private_write "$state/session-interface-denied" denied
    private_write "$state/runtime-ready" "$generation:$engine"
    sync
}

prepare_fresh_release() (
    local specification=$base/runtime.yaml compose_env=$base/runtime.env project_folder=$instance override=
    local flock lock configured
    flock=$(read_setting "$base/flock")
    require_executable "$flock"
    . "$base/lib/runtime.sh"
    . "$base/lib/exports.sh"
    lock=$instance/export-lock
    if [ ! -e "$lock" ]; then
        : > "$lock" || return
    fi
    require_private_file "$lock"
    private_write "$instance/flock" "$flock"
    configured=$(runtime_compose config --services)
    if check_list_member agent-docker "$configured"; then
        private_write "$state/session-starts-pending" 0
        require_idle_daemon || refuse 'The initial release needs an empty contained engine.'
    fi
    private_write "$state/bootstrap-lock-identity" "$(read_file_identity "$lock")"
    sync
)
