#!/bin/sh
# Publishes existing installation status formats from checked host observations.

publish_runtime_faults() (
    local configured containers inspected ids id fields time observers
    [ -s "$instance/status-folder" ] || return 0
    observers=$state/fault-timing
    mkdir -p "$observers"
    require_private_folder "$observers"
    configured=$(runtime_compose config --format json) || return
    containers=$(runtime_compose ps --all --format json) || return
    ids=$(runtime_compose ps --all -q) || return
    inspected=$state/.inspected.$$
    trap 'rm -f "$inspected"' 0
    fields='{{index .Config.Labels "com.docker.compose.service"}} {{.RestartCount}} {{.State.StartedAt}}'
    : > "$inspected"
    for id in $ids; do
        verify_container_id "$id" || return 1
        run_docker inspect --type container --format "$fields" "$id" >> "$inspected" || return
    done
    time=$(date -u +%FT%TZ)
    printf '%s\000' "$configured" "$containers" "$(cat "$inspected")" "$time" |
        write_observation faults "$observers"
)

publish_release_status() {
    local step=$1 previous subject changed started observers
    [ -s "$instance/status-folder" ] || return 0
    subject=$(read_setting "$version/subject") || return
    started=$(read_setting "$version/started") || return
    previous=$(read_setting "$version/previous") || return
    changed=$(date -u +%FT%TZ)
    observers=$state/fault-timing
    mkdir -p "$observers"
    require_private_folder "$observers"
    printf '%s\000' "$commit" "$subject" "$step" "$started" "$changed" "$previous" |
        write_observation update "$observers"
}

write_observation() (
    local action=$1 observations=$2 status image tools_mount observation_mount pending
    status=$(read_setting "$instance/status-folder") || return
    require_trusted_ancestors "$status"
    require_private_file "$base/tools/installation-observation.php"
    image=$(read_setting "$base/tools-image") || return
    case "$image" in sha256:*) verify_container_id "${image#sha256:}" || return 1 ;; *) return 1 ;; esac
    tools_mount=$(printf 'source=%s/tools' "$base" | sed 's/"/""/g') || return
    observation_mount=$(printf 'source=%s' "$observations" | sed 's/"/""/g') || return
    pending=$(mktemp "$status/.$action.XXXXXXXX") || return
    trap 'rm -f "$pending"' 0
    run_docker run --rm -i --network none --read-only --cap-drop ALL \
        --security-opt no-new-privileges --entrypoint php \
        --mount "type=bind,\"$tools_mount\",target=/supervisor,readonly" \
        --mount "type=bind,\"$observation_mount\",target=/observation" \
        "$image" /supervisor/installation-observation.php "$action" > "$pending" || return
    chmod 644 "$pending" || return
    mv -f "$pending" "$status/$action.json"
)
