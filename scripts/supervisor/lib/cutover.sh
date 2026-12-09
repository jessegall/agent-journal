#!/bin/sh
# Enables the reviewed runtime after the enrollment receipt is durable.

activate_runtime() {
    local git_executable status_folder
    [ "$service_registration" != foreground ] || refuse 'Use the explicit foreground runner for an unmanaged installation.'
    [ -d "$base/builds" ] || refuse 'The reviewed policy has no build recipes.'
    require_private_folder "$base/builds"
    git_executable=$(read_setting "$base/git")
    require_executable "$git_executable"
    private_write "$instance/git" "$git_executable"
    if [ -e "$base/status-folder" ]; then
        status_folder=$(read_setting "$base/status-folder")
        require_trusted_ancestors "$status_folder"
        private_write "$instance/status-folder" "$status_folder"
    fi
    require_ready_generation
    verify_cutover_policy
    if [ "$(read_setting "$state/installed-commit")" = empty ]; then
        prepare_fresh_release
    fi
    private_write "$state/session-interface-denied" denied
    detach_updater
    private_write "$state/runtime-ready" "$generation:$engine"
    sync
}

verify_cutover_policy() (
    local specification=$base/runtime.yaml compose_env=$base/runtime.env project_folder=$instance override=
    local configuration credential_volume
    . "$base/lib/runtime.sh"
    configuration=$(runtime_compose config --format json) || return
    credential_volume=$(read_setting "$reservation/credential-store")
    printf '%s\000' "$configuration" "${endpoint#unix://}" "$instance" "$recovery" "$credential_volume" |
        runtime_tool verify-runtime-policy || refuse 'The reviewed runtime can reach protected host resources.'
)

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
    verify_list_member app "$configured" && verify_list_member web "$configured" ||
        refuse 'The initial release needs the app and public front door.'
    if verify_list_member agent-docker "$configured"; then
        private_write "$state/session-starts-pending" 0
        require_idle_daemon || refuse 'The initial release needs an empty contained engine.'
    fi
    private_write "$state/bootstrap-lock-identity" "$(read_file_identity "$lock")"
    sync
)

detach_updater() {
    local containers id service
    containers=$(list_project_containers) || return
    for id in $containers; do
        verify_container_id "$id" || refuse 'The engine returned an ambiguous container identity.'
        service=$(call_engine inspect --type container --format '{{index .Config.Labels "com.docker.compose.service"}}' "$id") || return
        [ "$service" = updater ] || continue
        [ "$(call_engine inspect --type container --format '{{.State.Running}} {{.HostConfig.RestartPolicy.Name}}' "$id")" = 'false no' ] ||
            refuse 'The retired updater still has permission to run.'
        call_engine rm "$id" >/dev/null || return
    done
}
