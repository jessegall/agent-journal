#!/bin/sh
# Reserves one installation by host engine identity and Compose project.

verify_request() {
    require_trusted_ancestors "$home"
    verify_installation_folder
    require_private_folder "$registry"
    require_trusted_ancestors "$registry"
    require_private_folder "$policy"
    require_trusted_ancestors "$policy"
    require_private_folder "$docker_config"
    require_trusted_ancestors "$docker_config"
    protect_policy "$policy" "$installation"
    case "$credential_volume" in '' | [!a-z0-9]* | *[!a-z0-9_-]*) refuse 'The credential storage name is invalid.' ;; esac
    case "$endpoint" in unix:///?*) ;; *) refuse 'Enrollment requires a local Unix Docker endpoint.' ;; esac
    case "$project" in '' | [!a-z0-9]* | *[!a-z0-9_-]*) refuse 'The Compose project is invalid.' ;; esac
    case "$generation" in '' | . | .. | *[!a-zA-Z0-9._-]*) refuse 'The policy generation is invalid.' ;; esac
    case "$service_registration" in
        foreground) ;;
        systemd | launchd)
            require_executable "$init_system"
            ;;
        *) refuse 'The installed service manager is unknown.' ;;
    esac
    require_executable "$docker"
}

verify_installation_folder() {
    local parent
    case "$installation" in /*/?*) ;; *) refuse 'The installation folder must be an absolute path.' ;; esac
    if [ -e "$installation" ] || [ -L "$installation" ]; then
        require_trusted_ancestors "$installation"
        return
    fi
    parent=$(dirname "$installation")
    require_trusted_ancestors "$parent"
}

inspect_enrollment() {
    local base=$policy instance state layout
    if [ -e "$reservation" ] || [ -L "$reservation" ]; then
        require_private_folder "$reservation"
        instance=$(read_setting "$reservation/instance")
        state=$instance/state
        require_private_folder "$instance"
        require_private_folder "$state"
        [ "$(read_setting "$instance/installation")" = "$installation" ] || refuse 'The enrolled checkout changed.'
        layout=$(read_setting "$state/layout")
        if [ "$layout" = fresh ] && [ -f "$state/owner-provisioned" ]; then
            layout=existing
        fi
        printf '%s\n' "$layout"
        return
    fi
    classify_installation
}

protect_policy() {
    case "$1/" in "$2/"*) refuse 'The reviewed policy must be outside the installation checkout.' ;; esac
    case "$2/" in "$1/"*) refuse 'The reviewed policy cannot contain the installation checkout.' ;; esac
}

read_engine() {
    local engine
    engine=$(call_engine info --format '{{.ID}}') || refuse 'The enrolled engine is unavailable.'
    case "$engine" in '' | *[!a-zA-Z0-9:_-]*) refuse 'The engine identity is invalid.' ;; esac
    printf '%s\n' "$engine"
}

hash_reservation() {
    local framed signature
    framed=$(printf '%s:%s%s:%s' "${#engine}" "$engine" "${#project}" "$project")
    signature=$(printf '%s' "$framed" | openssl dgst -sha256 -r) || return
    printf '%s\n' "${signature%% *}"
}

call_engine() {
    env -i PATH=/usr/bin:/bin HOME="$home" DOCKER_CONFIG="$docker_config" "$docker" --host "$endpoint" "$@"
}

claim_reservation() {
    local instance_id
    if mkdir "$reservation" 2>/dev/null; then
        instance_id=$(openssl rand -hex 16) || return
        write_claim "$instance_id" || return
    else
        require_private_folder "$reservation"
        [ -e "$reservation/instance" ] || refuse 'The incomplete reservation needs owner recovery.'
        [ "$(read_setting "$reservation/owner")" = "$owner" ] || refuse 'The reservation belongs to another owner.'
        [ "$(read_setting "$reservation/engine")" = "$engine" ] || refuse 'The reserved engine no longer matches.'
        [ "$(read_setting "$reservation/project")" = "$project" ] || refuse 'The reserved project no longer matches.'
        [ "$(read_setting "$reservation/credential-store")" = "$credential_volume" ] ||
            refuse 'The reviewed credential store changed.'
        instance_id=$(read_setting "$reservation/instance")
        instance_id=${instance_id##*/}
    fi
    [ "${#instance_id}" -eq 32 ] || refuse 'The enrollment ID is invalid.'
    case "$instance_id" in *[!0123456789abcdef]*) refuse 'The enrollment ID is invalid.' ;; esac
    printf '%s\n' "$instance_id"
}

write_claim() {
    local instance=$home/.local/share/agent-journal-host/instances/$1
    local instances=${instance%/*}
    mkdir -p "$instances" || return
    require_private_folder "$instances"
    require_trusted_ancestors "$instances"
    mkdir "$instance" || return
    private_write "$reservation/owner" "$owner" || return
    private_write "$reservation/engine" "$engine" || return
    private_write "$reservation/project" "$project" || return
    private_write "$reservation/credential-store" "$credential_volume" || return
    sync
    private_write "$reservation/instance" "$instance" || return
    sync
}

claim_writer() {
    mkdir "$writer" || exit 75
    trap 'release_writer' 0
    trap 'exit 1' HUP INT TERM
}

initialize_instance() {
    require_private_folder "$instance"
    require_trusted_ancestors "$instance"
    mkdir -p "$state" "$instance/policy" "$recovery"
    require_private_folder "$state"
    require_private_folder "$instance/policy"
    require_private_folder "$recovery"
    require_trusted_ancestors "$recovery"
    if [ -e "$instance/active" ]; then
        [ "$(read_setting "$instance/active")" = "$generation" ] || refuse 'Deactivate the previous supervisor generation first.'
        [ "$(read_setting "$instance/docker")" = "$docker" ] || refuse 'The installed Docker command changed.'
        [ "$(read_setting "$instance/installation")" = "$installation" ] || refuse 'The enrolled checkout changed.'
        return
    fi
    private_write "$instance/id" "$instance_id"
    private_write "$instance/home" "$home"
    private_write "$instance/endpoint" "$endpoint"
    private_write "$instance/docker" "$docker"
    private_write "$instance/installation" "$installation"
    private_write "$instance/linger" "$linger"
    if [ "$service_registration" != foreground ]; then
        private_write "$instance/init-system" "$init_system"
    fi
    if [ "$service_registration" = systemd ] && [ "$linger" = yes ]; then
        require_executable "$login_service"
        private_write "$instance/login-service" "$login_service"
    fi
    copy_docker_configuration
    private_write "$state/stage" adopting
    private_write "$state/desired" "$generation"
    private_write "$instance/active" "$generation"
    sync
}

private_write() {
    local path=$1 pending
    shift
    pending=$path.pending.$$
    printf '%s\n' "$@" > "$pending" &&
        mv -f "$pending" "$path"
}

copy_docker_configuration() {
    local file
    mkdir -p "$instance/docker-config"
    require_private_folder "$instance/docker-config"
    for file in "$docker_config/"*; do
        [ -e "$file" ] || continue
        require_private_file "$file"
        cp "$file" "$instance/docker-config/${file##*/}" || return
    done
}

install_policy() {
    local pending name
    if [ -e "$base" ]; then
        require_private_folder "$base"
        [ "$(read_setting "$base/reviewed")" = "$(read_setting "$policy/reviewed")" ] || refuse 'The reviewed policy changed.'
        return
    fi
    pending=$(mktemp -d "$instance/policy/.install.XXXXXXXX")
    trap 'rm -rf "$pending"; release_writer' 0
    for name in run.sh register.sh control.sh qualify.sh journal-supervisor.service.in journal-supervisor.plist.in; do
        require_private_file "$policy/$name"
        copy_policy_file "$policy/$name" "$pending/$name" || return
    done
    copy_policy_folder "$policy/lib" "$pending/lib" || return
    copy_policy_folder "$policy/tools" "$pending/tools" || return
    for name in reviewed runtime.yaml runtime.env runtime-config volumes networks credential-image credential-volume tools-image repository branch; do
        require_private_file "$policy/$name"
        copy_policy_file "$policy/$name" "$pending/$name" || return
    done
    for name in accounts-volume git flock status-folder; do
        [ -e "$policy/$name" ] || continue
        require_private_file "$policy/$name"
        copy_policy_file "$policy/$name" "$pending/$name" || return
    done
    if [ -e "$policy/builds" ]; then
        copy_builds "$policy/builds" "$pending/builds" || return
    fi
    mv "$pending" "$base"
    trap 'release_writer' 0
}

copy_builds() {
    local source=$1 destination=$2 folder
    require_private_folder "$source"
    mkdir "$destination" || return
    for folder in "$source/"*; do
        copy_policy_folder "$folder" "$destination/${folder##*/}" || return
    done
}

copy_policy_folder() {
    local member
    require_private_folder "$1"
    mkdir "$2" || return
    for member in "$1/"*; do
        require_private_file "$member"
        copy_policy_file "$member" "$2/${member##*/}" || return
    done
}

copy_policy_file() {
    [ -f "$1" ] && [ ! -L "$1" ] || return 1
    cp "$1" "$2" || return
    case "$2" in *.sh) chmod 700 "$2" ;; *) chmod 600 "$2" ;; esac
}

verify_service_registration() {
    case "$service_registration" in
        foreground) ;;
        systemd)
            "$init_system" --user show-environment >/dev/null || refuse 'The systemd user bus is unavailable.'
            if [ "$linger" = yes ]; then
                [ "$("$login_service" show-user "$owner" --property=Linger --value)" = yes ] ||
                    refuse 'The installation owner must enable linger first.'
            fi
            ;;
        launchd)
            "$init_system" print "gui/$owner" >/dev/null || refuse 'The launchd GUI domain is unavailable.'
            ;;
    esac
}
