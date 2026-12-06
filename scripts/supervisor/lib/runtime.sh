#!/bin/sh
# Reconciles only the installed runtime and its recorded Docker resources.

run_runtime() (
    local progress spec project_folder compose_env inventory
    progress=$(engine_status)

    if [ "$progress" != dormant ]; then
        fence_runtime "$progress"
        return
    fi

    read_setting "$state/runtime-ready" >/dev/null
    require_private_script "$base/lib/runtime.sh"
    spec=$base/runtime.yaml
    project_folder=$instance
    compose_env=$base/runtime.env
    inventory=$state/services
    require_private_file "$compose_env"
    require_private_folder "$inventory"

    if ! verify_rendered_runtime || ! verify_live_runtime; then
        fence_runtime spec-mismatch
        return
    fi

    write_state heartbeat "$reservation" "$generation" "$engine" "$(date +%s)"
    if [ -e "$state/release-pending" ]; then
        reconcile_release || fence_runtime release-recovery-required
        return
    fi

    repair_services || { fence_runtime inventory-unavailable; return; }
    check_release || { write_state status release-deferred; printf '%s\n' release-deferred; return; }
    collect_disposable_containers || { fence_runtime inventory-unavailable; return; }
    collect_disposable_images || { fence_runtime inventory-unavailable; return; }
    write_state status reconciled
    printf '%s\n' reconciled
)

fence_runtime() {
    write_state credentials-admission denied
    write_state session-admission denied
    write_state status "$1"
    printf '%s\n' "$1"
}

docker_on_host() {
    env -i PATH=/usr/bin:/bin HOME="$instance" DOCKER_CONFIG="$docker_config" \
        "$docker" --host "$endpoint" "$@"
}

runtime_compose() {
    docker_on_host compose --project-name "$project" --project-directory "$project_folder" \
        --env-file "$compose_env" -f "$spec" "$@"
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
        service_name "$service" || return 1
        ids=$(runtime_compose ps --all -q "$service") || return
        [ -n "$ids" ] || continue
        container_id "$ids" && verify_container "$service" "$ids" || return 1
    done
}

service_name() {
    case "$1" in '' | [!a-z0-9]* | *[!a-z0-9_-]*) return 1 ;; esac
}

container_id() {
    case "$1" in '' | *[!0-9a-f]*) return 1 ;; esac
    [ "${#1}" -eq 64 ]
}

container_identity() {
    local template='{{json .Image}} {{json .Config}} {{json .HostConfig}} {{json .Mounts}} {{range $name, $network := .NetworkSettings.Networks}}{{json $name}} {{json $network.Aliases}} {{end}}'
    docker_on_host inspect --type container --format "$template" "$1"
}

verify_container() {
    local service=$1 id=$2 admitted actual
    admitted=$(read_setting "$inventory/$service") || return
    actual=$(container_identity "$id") || return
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
    fi

    container_id "$id" && verify_container "$service" "$id" || return 1
    status=$(container_status "$id") || return
    case "$status" in
        exited | created) docker_on_host start "$id" >/dev/null || return ;;
        unhealthy) restart_service "$service" "$id" || return ;;
        healthy | running | starting) ;;
        *) return 1 ;;
    esac

    verify_container "$service" "$id" && await_health "$id" || return
    rm -f "$state/fault-$service" "$state/restart-$service"
}

observe_protected_service() {
    local service=$1 id status
    id=$(runtime_compose ps --all -q "$service") || return
    status=missing

    if [ -n "$id" ]; then
        container_id "$id" || return 1
        status=$(container_status "$id") || return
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

container_status() {
    docker_on_host inspect --type container --format \
        '{{if .State.Health}}{{.State.Health.Status}}{{else}}{{.State.Status}}{{end}}' "$1"
}

await_health() {
    local status
    status=$(container_status "$1") || return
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
    docker_on_host restart "$id" >/dev/null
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
        container_id "$id" || continue
        contains_id "$id" "$retained" && continue
        contains_id "$id" "$registered" && continue
        expected=$(read_setting "$receipt") || return
        actual=$(container_identity "$id") || continue
        [ "$actual" = "$expected" ] || continue
        running=$(container_status "$id") || continue
        [ "$running" = exited ] || continue
        docker_on_host rm "$id" >/dev/null && rm -f "$receipt"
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
        container_id "$id" || continue
        image=sha256:$id
        contains_id "$image" "$retained" && continue
        expected=$(read_setting "$receipt") || return
        actual=$(docker_on_host image inspect --format '{{json .Config.Labels}}' "$image") || continue
        [ "$actual" = "$expected" ] || continue
        references=$(docker_on_host ps --all --filter "ancestor=$image" -q) || continue
        [ -z "$references" ] || continue
        docker_on_host image rm "$image" >/dev/null && rm -f "$receipt"
    done
    return 0
}

contains_id() {
    local candidate
    for candidate in $2; do
        [ "$candidate" = "$1" ] && return 0
    done
    return 1
}
