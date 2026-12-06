#!/bin/sh
# Records infrastructure and credential checkpoints before enrollment becomes ready.

resume_enrollment() {
    local stage step layout
    stage=$(read_setting "$state/stage")
    if [ "$stage" = ready ]; then
        verify_recovery_key
        return
    fi
    [ "$stage" = adopting ] || refuse 'The enrollment stage is unknown.'

    . "$base/lib/runtime.sh"
    . "$base/lib/release.sh"
    local specification=$base/runtime.yaml compose_env=$base/runtime.env project_folder=$instance override=
    local inventory=$state/services
    mkdir -p "$inventory"
    require_private_folder "$inventory"
    [ "$(runtime_compose config --format json)" = "$(read_setting "$base/runtime-config")" ] ||
        refuse 'The installed runtime differs from its reviewed specification.'
    step=$(read_enrollment_step)
    if [ "$step" = reserved ]; then
        layout=$(classify_installation)
        private_write "$state/layout" "$layout"
        private_write "$state/session-admission" denied
        private_write "$state/credentials-admission" denied
        record_enrollment_step identified
    fi

    layout=$(read_setting "$state/layout")
    if [ "$(read_enrollment_step)" = identified ]; then
        case "$layout" in
            fresh) create_infrastructure ;;
            existing) stop_adopted_services ;;
            *) refuse 'The installation layout could not be established.' ;;
        esac
        verify_infrastructure
        verify_adoption_boundary
        record_enrollment_step infrastructure
    fi
    if [ "$(read_enrollment_step)" = infrastructure ]; then
        verify_infrastructure
        store_recovery_key
        verify_existing_credentials
        record_enrollment_step credentials
    fi
    if [ "$(read_enrollment_step)" = credentials ]; then
        verify_infrastructure
        record_runtime
        record_enrollment_step ready
    fi
    [ "$(read_enrollment_step)" = ready ] || refuse 'The enrollment cannot publish readiness.'
    private_write "$state/stage" ready
    sync
}

verify_existing_credentials() {
    local credential_volume approved_image available manifest proof mount_source
    [ "$layout" = existing ] || return 0
    credential_volume=$(read_setting "$reservation/credential-store")
    available=$(call_engine volume ls --format '{{.Name}}') || return
    if ! check_list_member "$credential_volume" "$available"; then
        private_write "$state/credential-verification" recovery-required
        return
    fi

    approved_image=$(read_setting "$base/credential-image")
    case "$approved_image" in
        sha256:*) check_container_id "${approved_image#sha256:}" || return 1 ;;
        *) return 1 ;;
    esac
    [ "$(call_engine image inspect --format '{{.Id}}' "$approved_image")" = "$approved_image" ] ||
        refuse 'The reviewed credential image is unavailable.'
    manifest=$recovery/references.jsonl
    read_database "SELECT json_build_array(id, actor_type, actor_id, provider, credential_ref, remote_id)
        FROM integration_accounts ORDER BY id" > "$manifest" || return
    mount_source=$(printf 'source=%s/tools' "$base" | sed 's/"/""/g') || return
    proof=$(call_engine run --rm -i --network none --read-only --cap-drop ALL \
        --security-opt no-new-privileges --entrypoint php --env-file "$recovery/credentials.env" \
        --mount "type=bind,\"$mount_source\",target=/supervisor,readonly" \
        --mount "type=volume,source=$credential_volume,target=/srv/journal/credentials,readonly" \
        "$approved_image" /supervisor/verify-credentials.php /srv/journal/credentials < "$manifest") ||
        refuse 'The sealed credentials did not match their owners and references.'
    private_write "$recovery/verified-credentials" "$proof"
}

read_enrollment_step() {
    if [ -e "$state/enrollment-step" ]; then
        read_setting "$state/enrollment-step"
    else
        printf '%s\n' reserved
    fi
}

record_enrollment_step() {
    private_write "$state/enrollment-step" "$1" && sync
}

classify_installation() {
    local containers volumes volume expected matched=0
    containers=$(list_project_containers) || refuse 'The engine did not provide its container inventory.'
    volumes=$(call_engine volume ls --format '{{.Name}}') || refuse 'The engine did not provide its storage inventory.'
    expected="$(read_setting "$base/volumes") $(read_setting "$reservation/credential-store")"
    for volume in $expected; do
        check_service_name "$volume" || refuse 'The storage name is invalid.'
        if check_list_member "$volume" "$volumes"; then
            matched=$((matched + 1))
        fi
    done
    if [ -n "$containers" ] || [ "$matched" -gt 0 ]; then
        printf '%s\n' existing
        return
    fi
    [ ! -e "$installation/.installed-commit" ] || refuse 'The installed commit has no matching engine resources.'
    [ ! -e "$installation/.credentials.env" ] || refuse 'An existing credential file requires recovery evidence.'
    [ ! -s "$installation/.env" ] || check_settings_without_key "$installation/.env" ||
        refuse 'An existing credential setting requires recovery evidence.'
    printf '%s\n' fresh
}

check_settings_without_key() {
    awk '/^INTEGRATION_CREDENTIALS_KEY=/ { found=1 } END { exit found }' "$1"
}

list_project_containers() {
    call_engine ps --all --filter "label=com.docker.compose.project=$project" --no-trunc --format '{{.ID}}'
}

create_infrastructure() {
    local volumes networks volume network configured
    volumes=$(read_setting "$base/volumes")
    networks=$(read_setting "$base/networks")
    for volume in $volumes; do
        ensure_resource volume "$volume"
    done
    ensure_resource volume "$(read_setting "$reservation/credential-store")"
    for network in $networks; do
        ensure_resource network "$network"
    done
    runtime_compose up -d --no-deps --wait postgres redis >/dev/null
    configured=$(runtime_compose config --services)
    if check_list_member agent-docker "$configured"; then
        runtime_compose up -d --no-deps --wait agent-docker >/dev/null
    fi
}

ensure_resource() {
    local type=$1 name=$2 found belongs
    check_service_name "$name" || refuse 'The infrastructure name is invalid.'
    found=$(call_engine "$type" ls --format '{{.Name}}') || return
    if ! check_list_member "$name" "$found"; then
        call_engine "$type" create --label "org.agent-journal.installation=$instance_id" "$name" >/dev/null || return
    fi
    belongs=$(call_engine "$type" inspect --format '{{index .Labels "org.agent-journal.installation"}}' "$name") || return
    [ "$belongs" = "$instance_id" ] || refuse 'An existing infrastructure resource belongs to another installation.'
}

stop_adopted_services() {
    local containers id service policy_value status
    containers=$(list_project_containers) || return
    for id in $containers; do
        check_container_id "$id" || refuse 'The engine returned an ambiguous container identity.'
        service=$(call_engine inspect --type container --format '{{index .Config.Labels "com.docker.compose.service"}}' "$id") || return
        case "$service" in
            updater | credentials)
                policy_value=$(call_engine inspect --type container --format '{{.HostConfig.RestartPolicy.Name}}' "$id") || return
                if [ "$policy_value" != no ]; then
                    call_engine update --restart=no "$id" >/dev/null || return
                fi
                status=$(read_container_status "$id") || return
                case "$status" in
                    exited | created) ;;
                    *) call_engine stop --time 120 "$id" >/dev/null || return ;;
                esac
                [ "$(call_engine inspect --type container --format '{{.State.Running}} {{.HostConfig.RestartPolicy.Name}}' "$id")" = 'false no' ] ||
                    refuse 'A legacy service can still restart.'
                ;;
        esac
    done
}

verify_infrastructure() {
    local database queue storage db_id queue_id configured daemon pending
    database=$(read_database 'SELECT system_identifier, current_database(), oid FROM pg_control_system(), pg_database WHERE datname=current_database()') || return
    [ -n "$database" ] || refuse 'The enrolled database did not identify itself.'
    queue=$(runtime_compose exec -T redis redis-cli --raw PING) || return
    [ "$queue" = PONG ] || refuse 'The enrolled queue did not answer PING.'
    db_id=$(runtime_compose ps --all -q postgres) || return
    queue_id=$(runtime_compose ps --all -q redis) || return
    check_container_id "$db_id" && check_container_id "$queue_id" || refuse 'Database and queue identities are ambiguous.'
    storage=$(call_engine inspect --type container --format '{{json .Mounts}}' "$db_id") || return
    [ -n "$storage" ] || refuse 'The database storage identity is unknown.'
    configured=$(runtime_compose config --services) || return
    daemon=
    if check_list_member agent-docker "$configured"; then
        daemon=$(runtime_compose exec -T agent-docker docker info --format '{{.ID}}') || return
        [ -n "$daemon" ] && [ "$daemon" != "$engine" ] || refuse 'The contained daemon is not isolated from the host engine.'
    fi
    pending=$state/.infrastructure.$$
    printf '%s\n' "$engine" "$database" "$db_id" "$queue_id" "$storage" "$daemon" > "$pending" || return
    if [ -f "$state/infrastructure" ]; then
        require_private_file "$state/infrastructure"
        cmp -s "$state/infrastructure" "$pending" || refuse 'An enrolled infrastructure identity changed.'
        rm -f "$pending"
    else
        private_write "$state/database-identity" "$database"
        sync
        mv -f "$pending" "$state/infrastructure"
        sync
    fi
}

verify_adoption_boundary() {
    local configured service id inspection
    configured=$(runtime_compose config --services) || return
    for service in $configured; do
        case "$service" in credentials | updater) continue ;; esac
        id=$(runtime_compose ps --all -q "$service") || return
        [ -n "$id" ] || continue
        check_container_id "$id" || refuse 'The service identity is ambiguous.'
        inspection=$(call_engine inspect --type container --format '{{json .}}' "$id") || return
        printf '%s\000' "$inspection" "${endpoint#unix://}" "$instance" "$recovery" |
            runtime_tool verify-boundary || refuse 'A running service can reach protected host resources.'
    done
}

store_recovery_key() {
    local key current older pending fingerprint
    key=$recovery/credentials.env
    current=$installation/.credentials.env
    older=$installation/.env
    record_credential_volume
    if [ -e "$key" ]; then
        verify_recovery_key
        return
    fi
    pending=$recovery/.credentials-pending
    if [ -e "$pending" ]; then
        require_private_file "$pending"
    elif [ "$layout" = fresh ]; then
        write_installation_key "$pending" || return
    else
        copy_installation_key "$current" "$older" "$pending.$$" || refuse 'The existing credential store needs owner recovery.'
        mv -f "$pending.$$" "$pending" || return
    fi
    fingerprint=$(hash_private_file "$pending") || return
    private_write "$recovery/key-fingerprint" "$fingerprint"
    private_write "$recovery/volume" "$(read_setting "$reservation/credential-store")"
    private_write "$recovery/engine" "$engine"
    sync
    mv -f "$pending" "$key"
    sync
}

record_credential_volume() {
    local volume available volume_identity
    volume=$(read_setting "$reservation/credential-store")
    available=$(call_engine volume ls --format '{{.Name}}') || return
    if check_list_member "$volume" "$available"; then
        volume_identity=$(call_engine volume inspect --format '{{.Name}} {{.CreatedAt}} {{.Driver}}' "$volume") || return
        [ -n "$volume_identity" ] || refuse 'The credential volume has no identity.'
    else
        volume_identity=missing
    fi
    if [ -e "$recovery/volume-identity" ]; then
        [ "$(read_setting "$recovery/volume-identity")" = "$volume_identity" ] ||
            refuse 'The credential volume was replaced.'
        return
    fi
    private_write "$recovery/volume-identity" "$volume_identity"
    sync
}

verify_recovery_key() {
    local key fingerprint
    key=$recovery/credentials.env
    require_private_file "$key"
    fingerprint=$(hash_private_file "$key") || return
    [ "$fingerprint" = "$(read_setting "$recovery/key-fingerprint")" ] || refuse 'The recovery key fingerprint changed.'
    [ "$(read_setting "$recovery/volume")" = "$(read_setting "$reservation/credential-store")" ] ||
        refuse 'The recovery volume identity changed.'
    [ "$(read_setting "$recovery/engine")" = "$engine" ] || refuse 'The recovery engine identity changed.'
    record_credential_volume
}

write_installation_key() {
    local destination=$1
    printf 'INTEGRATION_CREDENTIALS_KEY=' > "$destination.$$" || return
    openssl rand -base64 32 >> "$destination.$$" || return
    mv -f "$destination.$$" "$destination"
}

copy_installation_key() {
    local current=$1 older=$2 destination=$3
    read_installation_key "$current" > "$recovery/.current" || return
    read_installation_key "$older" > "$recovery/.older" || return
    if [ -s "$recovery/.current" ] && [ -s "$recovery/.older" ]; then
        if ! cmp -s "$recovery/.current" "$recovery/.older"; then
            rm -f "$recovery/.current" "$recovery/.older"
            return 1
        fi
    fi
    if [ -s "$recovery/.current" ]; then
        cp "$recovery/.current" "$destination" || return
    else
        cp "$recovery/.older" "$destination" || return
    fi
    rm -f "$recovery/.current" "$recovery/.older"
    [ -s "$destination" ]
}

read_installation_key() {
    [ -e "$1" ] || return 0
    require_private_file "$1"
    awk '
        /^INTEGRATION_CREDENTIALS_KEY=/ {
            sub(/\r$/, "")
            if (length($0) != 72 || $0 !~ /^INTEGRATION_CREDENTIALS_KEY=[A-Za-z0-9+\/]+=$/ || found++) exit 1
            print
        }
    ' "$1"
}

hash_private_file() {
    local digest
    digest=$(openssl dgst -sha256 -r < "$1") || return
    printf '%s\n' "${digest%% *}"
}

record_runtime() {
    local configured service id commit
    configured=$(runtime_compose config --services)
    for service in $configured; do
        check_service_name "$service" || refuse 'The reviewed service list contains an invalid name.'
        id=$(runtime_compose ps --all -q "$service") || return
        [ -n "$id" ] || continue
        check_container_id "$id" || refuse 'The service identity is ambiguous.'
        private_write "$inventory/$service" "$(read_container_identity "$id")"
        private_write "$inventory/$service-id" "$id"
    done
    if [ "$layout" = existing ]; then
        commit=$(read_setting "$installation/.installed-commit") || return
        case "$commit" in '' | *[!0-9a-f]*) refuse 'The installed commit is unavailable.' ;; esac
        [ "${#commit}" -eq 40 ] || [ "${#commit}" -eq 64 ] || refuse 'The installed commit is invalid.'
    else
        commit=empty
    fi
    private_write "$state/database-baseline" "$commit"
    private_write "$state/installed-commit" "$commit"
    private_write "$state/runtime-config" "$(read_setting "$base/runtime-config")"
}
