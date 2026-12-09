#!/bin/sh
# Reconciles only the installed runtime and its recorded Docker resources.

run_runtime() (
    local progress specification project_folder compose_env inventory override
    progress=$(engine_status)

    if [ "$progress" != dormant ]; then
        block_runtime "$progress"
        return
    fi

    read_setting "$state/runtime-ready" >/dev/null
    require_private_script "$base/lib/release.sh"
    require_private_script "$base/lib/exports.sh"
    . "$base/lib/release.sh"
    . "$base/lib/exports.sh"
    . "$base/lib/observations.sh"
    specification=$base/runtime.yaml
    if [ -e "$state/serving-spec" ]; then
        specification=$state/serving-spec
        require_private_file "$specification"
    fi
    project_folder=$instance
    compose_env=$base/runtime.env
    inventory=$state/services
    override=
    if [ -e "$state/exports.yaml" ]; then
        override=$state/exports.yaml
        require_private_file "$override"
    fi
    require_private_file "$compose_env"
    require_private_folder "$inventory"

    if [ -e "$state/release-pending" ]; then
        if reconcile_release; then
            write_state status reconciled
            printf '%s\n' reconciled
        else
            block_runtime release-recovery-required
        fi
        return
    fi
    if [ -e "$state/export-pending" ]; then
        if recover_export; then
            write_state status reconciled
            printf '%s\n' reconciled
        else
            block_runtime export-recovery-required
        fi
        return
    fi

    if ! verify_rendered_runtime || ! verify_live_runtime; then
        block_runtime spec-mismatch
        return
    fi

    write_state heartbeat "$reservation" "$generation" "$engine" "$(date +%s)"
    if ! is_fresh_bootstrap; then
        repair_services || { block_runtime inventory-unavailable; return; }
    fi
    publish_runtime_faults || write_state observation-status unavailable
    verify_exports || write_state export-status deferred
    collect_disposable_containers || { block_runtime inventory-unavailable; return; }
    collect_disposable_images || { block_runtime inventory-unavailable; return; }
    verify_release || { write_state status release-deferred; printf '%s\n' release-deferred; return; }
    write_state status reconciled
    printf '%s\n' reconciled
)

is_fresh_bootstrap() {
    [ -f "$state/installed-commit" ] && [ "$(read_setting "$state/installed-commit")" = empty ]
}

block_runtime() {
    write_state credentials-admission denied
    write_state session-admission denied
    write_state status "$1"
    printf '%s\n' "$1"
}

run_docker() {
    env -i PATH=/usr/bin:/bin HOME="$instance" DOCKER_CONFIG="$docker_config" \
        "$docker" --host "$endpoint" "$@"
}

runtime_compose() {
    if [ -n "$override" ]; then
        set -- -f "$override" "$@"
    fi

    run_docker compose --project-name "$project" --project-directory "$project_folder" \
        --env-file "$compose_env" -f "$specification" "$@"
}

runtime_compose_file() {
    local specification=$1 override=$2
    shift 2
    runtime_compose "$@"
}

runtime_tool() {
    local action=$1 image mount_source
    image=$(read_setting "$base/tools-image") || return
    case "$image" in sha256:*) verify_container_id "${image#sha256:}" || return 1 ;; *) return 1 ;; esac
    require_private_folder "$base/tools"
    require_private_file "$base/tools/compose-spec.php"
    mount_source=$(printf 'source=%s/tools' "$base" | sed 's/"/""/g') || return
    run_docker run --rm -i --network none --read-only --cap-drop ALL \
        --security-opt no-new-privileges --entrypoint php \
        --mount "type=bind,\"$mount_source\",target=/supervisor,readonly" \
        "$image" /supervisor/compose-spec.php "$action"
}

write_checkpoint() {
    write_state "$@" && sync
}

verify_rendered_runtime() {
    local rendered expected
    expected=$(read_setting "$state/runtime-config") || return
    rendered=$(runtime_compose config --format json) || return
    [ "$rendered" = "$expected" ]
}

verify_live_runtime() {
    local services service ids
    services=$(runtime_compose config --services) || return
    [ -n "$services" ] || return 1
    for service in $services; do
        verify_service_name "$service" || return 1
        ids=$(runtime_compose ps --all -q "$service") || return
        [ -n "$ids" ] || continue
        verify_container_id "$ids" && verify_container "$service" "$ids" || return 1
    done
}

verify_service_name() {
    case "$1" in '' | [!a-z0-9]* | *[!a-z0-9_-]*) return 1 ;; esac
}

verify_container_id() {
    case "$1" in '' | *[!0-9a-f]*) return 1 ;; esac
    [ "${#1}" -eq 64 ]
}

read_container_identity() {
    local template
    template='{{json .Image}} {{json .Config.Entrypoint}} {{json .Config.Cmd}} {{json .Config.Env}}
{{json .Config.User}} {{json .Config.WorkingDir}} {{json .Config.Labels}} {{json .Config.Healthcheck}}
{{if ne .Config.Hostname (slice .Id 0 12)}}{{json .Config.Hostname}}{{end}}
{{json .HostConfig}} {{json .Mounts}}
{{range $name, $network := .NetworkSettings.Networks}}{{json $name}} {{json $network.Aliases}} {{end}}'
    run_docker inspect --type container --format "$template" "$1"
}

verify_container() {
    local service=$1 id=$2 admitted_id
    admitted_id=$(read_setting "$inventory/$service-id") || return
    [ "$admitted_id" = "$id" ] && verify_container_specification "$service" "$id"
}

verify_container_specification() {
    local service=$1 id=$2 admitted actual
    admitted=$(read_setting "$inventory/$service") || return
    actual=$(read_container_identity "$id") || return
    [ "$actual" = "$admitted" ]
}

repair_services() {
    local services service
    services=$(runtime_compose config --services) || return
    for service in $services; do
        case "$service" in
            app | web | queue | reverb | dispatcher | scheduler | ticker | share)
                repair_service "$service" || write_state "fault-$service" ordinary-service unresolved
                ;;
            *)
                observe_protected_service "$service" || return
                ;;
        esac
    done
}

repair_service() {
    local service=$1 id status
    id=$(runtime_compose ps --all -q "$service") || return

    if [ -z "$id" ]; then
        read_setting "$inventory/$service" >/dev/null || return
        runtime_compose up -d --no-deps --wait "$service" >/dev/null || return
        id=$(runtime_compose ps --all -q "$service") || return
        verify_container_id "$id" && verify_container_specification "$service" "$id" || return 1
        record_service_identity "$service" "$id" || return
    fi

    verify_container_id "$id" && verify_container "$service" "$id" || return 1
    status=$(read_container_status "$id") || return
    case "$status" in
        exited | created) run_docker start "$id" >/dev/null || return ;;
        unhealthy) restart_service "$service" "$id" || return ;;
        healthy | running | starting) ;;
        *) return 1 ;;
    esac

    verify_container "$service" "$id" && await_health "$id" || return
    rm -f "$state/fault-$service" "$state/restart-$service"
}

record_service_identity() {
    local service=$1 id=$2
    printf '%s\n' "$id" > "$inventory/.$service-id.$$" || return
    mv -f "$inventory/.$service-id.$$" "$inventory/$service-id"
}

observe_protected_service() {
    local service=$1 id status
    id=$(runtime_compose ps --all -q "$service") || return
    status=missing

    if [ -n "$id" ]; then
        verify_container_id "$id" || return 1
        status=$(read_container_status "$id") || return
    fi

    case "$status" in
        healthy | running | starting)
            rm -f "$state/fault-$service"
            ;;
        *)
            case "$service" in
                credentials) write_state "fault-$service" credential-service "$status" ;;
                postgres | redis) write_state "fault-$service" infrastructure "$status" ;;
                agent-docker) write_state "fault-$service" driver-supervisor "$status" ;;
                *) write_state "fault-$service" one-shot "$status" ;;
            esac
            ;;
    esac
}

read_container_status() {
    run_docker inspect --type container --format \
        '{{if and .State.Running .State.Health}}{{.State.Health.Status}}{{else}}{{.State.Status}}{{end}}' "$1"
}

await_health() {
    local status
    status=$(read_container_status "$1") || return
    case "$status" in healthy | running) return 0 ;; *) return 1 ;; esac
}

restart_service() {
    local service=$1 id=$2 attempts=0
    if [ -e "$state/restart-$service" ]; then
        attempts=$(read_setting "$state/restart-$service") || return
    fi
    case "$attempts" in '' | *[!0-9]*) return 1 ;; esac
    [ "$attempts" -lt 3 ] || return 1
    write_state "restart-$service" "$((attempts + 1))"
    run_docker restart "$id" >/dev/null
}

collect_disposable_containers() {
    local receipt id expected actual running retained registered
    [ -d "$state/candidates" ] || return 0
    require_private_folder "$state/candidates"
    retained=$(read_setting "$state/retained-containers") || return
    registered=$(runtime_compose ps --all -q) || return
    for receipt in "$state/candidates/"*; do
        [ -f "$receipt" ] || continue
        id=${receipt##*/}
        verify_container_id "$id" || continue
        verify_list_member "$id" "$retained" && continue
        verify_list_member "$id" "$registered" && continue
        expected=$(read_setting "$receipt") || return
        actual=$(read_container_identity "$id") || continue
        [ "$actual" = "$expected" ] || continue
        running=$(read_container_status "$id") || continue
        [ "$running" = exited ] || continue
        run_docker rm "$id" >/dev/null && rm -f "$receipt"
    done
    return 0
}

collect_disposable_images() {
    local receipt id image expected actual references retained
    [ -d "$state/retired-images" ] || return 0
    require_private_folder "$state/retired-images"
    retained=$(read_setting "$state/retained-images") || return
    for receipt in "$state/retired-images/"*; do
        [ -f "$receipt" ] || continue
        id=${receipt##*/}
        verify_container_id "$id" || continue
        image=sha256:$id
        verify_list_member "$image" "$retained" && continue
        expected=$(read_setting "$receipt") || return
        actual=$(run_docker image inspect --format '{{json .Config.Labels}}' "$image") || continue
        [ "$actual" = "$expected" ] || continue
        references=$(run_docker ps --all --filter "ancestor=$image" -q) || continue
        [ -z "$references" ] || continue
        run_docker image rm "$image" >/dev/null && rm -f "$receipt"
    done
    return 0
}

verify_list_member() {
    local candidate
    for candidate in $2; do
        [ "$candidate" = "$1" ] && return 0
    done
    return 1
}
