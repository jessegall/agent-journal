#!/bin/sh
# Accepts only project grants recorded by the host.

verify_exports() (
    local request project_id grant_id grant source destination identity expected descriptor
    request=$state/export-request
    [ -e "$request" ] || return 0
    require_private_script "$base/lib/exports.sh"
    require_private_file "$request"
    { IFS= read -r project_id && IFS= read -r grant_id && ! IFS= read -r descriptor; } < "$request" || return 1
    export_id "$project_id" && export_id "$grant_id" || return 1
    require_private_folder "$instance/grants"
    grant=$instance/grants/$grant_id
    require_private_folder "$grant"
    [ "$(read_setting "$grant/project")" = "$project_id" ] || return 1
    source=$(read_setting "$grant/source") || return
    destination=$(read_setting "$grant/destination") || return
    [ "$destination" = "/srv/journal/project-exports/$grant_id" ] || return 1
    require_export_source "$source" || return
    expected=$(read_setting "$grant/identity") || return
    identity=$(read_file_identity "$source") || return
    [ "$identity" = "$expected" ] || return 1

    if [ -e "$grant/receipt" ]; then
        read_setting "$grant/receipt" > "$state/.export-receipt.$$" || return
        mv -f "$state/.export-receipt.$$" "$state/export-receipt"
        return
    fi

    apply_export
)

export_id() {
    case "$1" in '' | [!a-z0-9]* | *[!a-z0-9_-]*) return 1 ;; esac
}

require_export_source() {
    local source=$1 protected path installed
    case "$source" in /?*) ;; *) return 1 ;; esac
    [ -d "$source" ] && [ ! -L "$source" ] || return 1
    require_trusted_ancestors "$source"
    [ "$(printf '%s' "$source" | LC_ALL=C tr -d '[:cntrl:]')" = "$source" ] || return 1
    installed=$(read_setting "$instance/installation") || return
    for protected in "$instance" "$reservation" "$installed" /etc /var /run /tmp /System; do
        verify_path_overlap "$source" "$protected" && return 1
    done
    [ -s "$instance/export-mounts" ] || return 1
    require_private_file "$instance/export-mounts"
    while IFS= read -r path; do
        case "$path" in "$source"/*) return 1 ;; esac
    done < "$instance/export-mounts"
    return 0
}

verify_path_overlap() {
    case "$1/" in "$2/"*) return 0 ;; esac
    case "$2/" in "$1/"*) return 0 ;; esac
    return 1
}

read_file_identity() {
    stat -c '%d:%i' "$1" 2>/dev/null || stat -f '%d:%i' "$1"
}

apply_export() (
    local lock flock broker_identity before previous candidate rendered daemon_id
    lock=$instance/export-lock
    flock=$(read_setting "$instance/flock") || return
    require_executable "$flock"
    require_private_file "$lock"
    exec 9< "$lock"
    "$flock" -x -n 9 || return
    broker_identity=$(read_setting "$state/session-lock-identity") || return
    [ "$broker_identity" = "$(read_file_identity "$lock")" ] || return 1
    [ "$(read_setting "$state/session-admission")" = open ] || return 1
    require_idle_daemon || return
    [ "$(read_file_identity "$source")" = "$identity" ] || return 1
    daemon_id=$(runtime_compose ps --all -q agent-docker) || return
    verify_container_id "$daemon_id" || return 1
    before=$(inspect_container "$daemon_id") || return
    previous=$(read_setting "$state/runtime-config") || return
    candidate=$state/.export-trial
    printf '%s\000' "$previous" "$source" "$destination" | runtime_tool export > "$candidate" || return
    rendered=$(runtime_compose_file "$specification" "$candidate" config --format json) || return
    printf '%s\000' "$previous" "$rendered" "$source" "$destination" | runtime_tool verify-export || return
    write_checkpoint export-pending "$grant_id" || return
    write_checkpoint session-admission denied || return
    runtime_compose_file "$specification" "$candidate" up -d --no-deps --wait agent-docker >/dev/null || return
    accept_export "$before" "$rendered" "$candidate"
)

accept_export() {
    local before=$1 rendered=$2 candidate=$3 daemon_id after actual
    daemon_id=$(runtime_compose_file "$specification" "$candidate" ps --all -q agent-docker) || return
    verify_container_id "$daemon_id" || return 1
    after=$(inspect_container "$daemon_id") || return
    printf '%s\000' "$before" "$after" "$source" "$destination" | runtime_tool verify-mount || return
    actual=$(read_container_identity "$daemon_id") || return
    await_health "$daemon_id" || return
    [ "$(read_file_identity "$source")" = "$identity" ] || return 1
    mv -f "$candidate" "$state/exports.yaml" || return
    write_state runtime-config "$rendered" || return
    printf '%s\n' "$actual" > "$inventory/.agent-docker.$$" || return
    mv -f "$inventory/.agent-docker.$$" "$inventory/agent-docker" || return
    record_service_identity agent-docker "$daemon_id" || return
    printf '%s\n%s\n%s\n' "$project_id" "$grant_id" "$daemon_id" > "$grant/.receipt.$$" || return
    mv -f "$grant/.receipt.$$" "$grant/receipt" || return
    write_checkpoint export-receipt "$project_id" "$grant_id" "$daemon_id" || return
    write_checkpoint export-pending committed || return
    reopen_exports
}

require_idle_daemon() {
    local live pending
    live=$(runtime_compose exec -T agent-docker docker ps --filter status=running --filter status=restarting -q) || return
    pending=$(read_setting "$state/session-starts-pending") || return
    [ -z "$live" ] && [ "$pending" = 0 ]
}

recover_export() (
    local flock lock daemon_id
    lock=$instance/export-lock
    flock=$(read_setting "$instance/flock") || return
    require_executable "$flock"
    require_private_file "$lock"
    exec 9< "$lock"
    "$flock" -x -n 9 || return
    [ "$(read_setting "$state/session-lock-identity")" = "$(read_file_identity "$lock")" ] || return 1
    if [ "$(read_setting "$state/export-pending")" = committed ]; then
        verify_rendered_runtime && verify_live_runtime && reopen_exports
        return
    fi
    write_checkpoint session-admission denied || return
    require_idle_daemon && verify_rendered_runtime || return
    runtime_compose up -d --no-deps --wait agent-docker >/dev/null || return
    daemon_id=$(runtime_compose ps --all -q agent-docker) || return
    verify_container_id "$daemon_id" && verify_container_specification agent-docker "$daemon_id" && await_health "$daemon_id" || return
    record_service_identity agent-docker "$daemon_id" || return
    rm -f "$state/.export-trial" || return
    reopen_exports
)

reopen_exports() {
    write_checkpoint session-admission open && rm -f "$state/export-pending"
}

inspect_container() {
    run_docker inspect --type container --format '{{json .}}' "$1"
}
