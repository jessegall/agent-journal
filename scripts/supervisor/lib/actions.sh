#!/bin/sh
# Shared by the installed supervisor and its registration command.

refuse() {
    printf '%s\n' "$1" >&2
    exit 78
}

open_reservation() {
    local reservation="$1" action="$2" owner instance project engine
    local instance_id generation endpoint docker state docker_config
    owner=$(id -u)
    require_private_folder "$reservation"
    require_trusted_ancestors "$reservation"
    [ "$(read_setting "$reservation/owner")" = "$owner" ] || refuse 'The reservation belongs to another owner.'
    instance=$(read_setting "$reservation/instance")
    project=$(read_setting "$reservation/project")
    engine=$(read_setting "$reservation/engine")
    require_private_folder "$instance"
    require_trusted_ancestors "$instance"
    instance_id=$(read_setting "$instance/id")
    generation=$(read_setting "$instance/active")
    endpoint=$(read_setting "$instance/endpoint")
    docker=$(read_setting "$instance/docker")
    validate_identity
    state=$instance/state
    docker_config=$instance/docker-config
    require_private_folder "$state"
    require_private_folder "$docker_config"
    require_private_folder "$instance/policy"
    require_private_folder "$instance/policy/$generation"
    [ "$base" = "$instance/policy/$generation" ] || refuse 'The supervisor executable is not the active generation.'
    require_private_script "$base/run.sh"
    require_private_folder "$base/lib"
    require_private_script "$base/lib/actions.sh"
    read_setting "$base/runtime.yaml" >/dev/null
    "$action"
}

validate_identity() {
    case "$instance_id" in '' | *[!0123456789abcdef]*) refuse 'The instance ID is invalid.' ;; esac
    [ "${#instance_id}" -eq 32 ] || refuse 'The instance ID is invalid.'
    case "$generation" in '' | . | .. | *[!a-zA-Z0-9._-]*) refuse 'The generation is invalid.' ;; esac
    case "$project" in '' | [!a-z0-9]* | *[!a-z0-9_-]*) refuse 'The Compose project is invalid.' ;; esac
    case "$engine" in '' | *[!a-zA-Z0-9:_-]*) refuse 'The engine ID is invalid.' ;; esac
    case "$endpoint" in unix:///?*) ;; *) refuse 'The Docker endpoint must be a local Unix socket.' ;; esac
    require_executable "$docker"
}

require_ready_generation() {
    [ "$(read_setting "$state/stage")" = ready ] || refuse 'The installation is not ready.'
    [ "$(read_setting "$state/desired")" = "$generation" ] || refuse 'The installation requires another generation.'
    [ "$(read_setting "$instance/active")" = "$generation" ] || refuse 'The active generation changed.'
}

record_progress() {
    local progress
    progress=$(engine_status)
    write_state status "$progress"
    if [ "$progress" = dormant ]; then
        write_state heartbeat "$reservation" "$generation" "$engine" "$(date +%s)"
    fi
    printf '%s\n' "$progress"
}

engine_status() {
    local actual
    if ! actual=$(env -i PATH=/usr/bin:/bin HOME="$instance" DOCKER_CONFIG="$docker_config" \
        "$docker" --host "$endpoint" info --format '{{.ID}}'); then
        printf '%s\n' waiting-for-engine
        return
    fi

    if [ "$actual" != "$engine" ]; then
        printf '%s\n' engine-mismatch
        return
    fi

    printf '%s\n' dormant
}

write_state() {
    local name=$1 pending
    shift
    pending=$state/.$name.$$
    printf '%s\n' "$@" > "$pending"
    mv -f "$pending" "$state/$name"
}

release_writer() {
    if [ -n "${sleeper-}" ]; then
        kill "$sleeper" 2>/dev/null || true
    fi
    rmdir "$writer"
}

read_setting() {
    local path="$1"
    require_private_file "$path"
    cat "$path"
}

require_private_file() {
    local path="$1"
    [ -f "$path" ] && [ ! -L "$path" ] && [ "$(read_file_mode "$path")" = "$owner 600" ] ||
        refuse "A required private file is missing or unsafe: $path"
}

require_private_folder() {
    [ -d "$1" ] && [ ! -L "$1" ] && [ "$(read_file_mode "$1")" = "$owner 700" ] ||
        refuse "A required private folder is missing or unsafe: $1"
}

require_private_script() {
    [ -f "$1" ] && [ -x "$1" ] && [ ! -L "$1" ] && [ "$(read_file_mode "$1")" = "$owner 700" ] ||
        refuse "An installed script is missing or unsafe: $1"
}

require_executable() {
    case "$1" in /*) ;; *) refuse 'An executable path is not absolute.' ;; esac
    [ -f "$1" ] && [ -x "$1" ] || refuse "An enrolled executable is unavailable: $1"
    require_trusted_ancestors "$(dirname "$1")"
}

require_trusted_ancestors() {
    local path="$1" canonical permissions holder mode
    canonical=$(cd -P "$path" && pwd) || refuse "A host folder is unavailable: $path"
    [ "$canonical" = "$path" ] || refuse "A host folder is not canonical: $path"

    while [ "$path" != / ]; do
        permissions=$(read_file_mode "$path")
        holder=${permissions% *}
        mode=${permissions##* }
        case "$holder" in 0 | "$owner") ;; *) refuse "Another user owns a protected ancestor: $path" ;; esac
        case "$mode" in *[0145][0145]) ;; *) refuse "A protected ancestor permits other writers: $path" ;; esac
        path=$(dirname "$path")
    done
}

read_file_mode() {
    stat -c '%u %a' "$1" 2>/dev/null || stat -f '%u %Lp' "$1"
}
