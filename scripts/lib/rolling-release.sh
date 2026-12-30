#!/bin/sh
# Replaces the web app while the front door continues passing requests to a ready container.

FRONT_DOOR_SOCKET=/run/journal-caddy.sock

# Checks whether the candidate can start alongside the installed app on the current database and services; notes in the
# work folder when it has migrations to run beside that app first.
can_roll_release() {
    local old
    docker compose exec -T web test -S "$FRONT_DOOR_SOCKET" >/dev/null 2>&1 || return 1
    old=$(docker compose ps -q app) || return 1
    case $old in ''|*[!0-9a-f]*) return 1 ;; esac
    unchanged_rollout_services "$1" || return 1
    if ! docker compose run --rm --no-deps -T app php artisan migrate:status --pending=1 >/dev/null 2>&1; then
        docker compose run --rm --no-deps -T app php artisan journal:migrations-can-roll >/dev/null 2>&1 || return 1
        touch "$1/migrates-beside" || return 1
    fi
    printf '%s\n' "$old" > "$1/rolling-app"
}

# Checks the files and images of services a rolling app update must keep running.
unchanged_rollout_services() {
    local paths before after service image images
    set -- "$1" compose.yaml compose.domain.yaml composer.lock config/reverb.php routes/channels.php \
        .docker/signals/start.sh .docker/agent/dockerd.sh installer/helm/journal/files/lib/agents-network.sh
    paths=$1
    shift
    before=$(mark_files "$paths/previous" "$@") || return 1
    after=$(mark_files . "$@") || return 1
    [ "$before" = "$after" ] || return 1

    while read -r service image; do
        case $service in web|hooks|tunnel|artifact-viewer) ;; *) continue ;; esac
        images=$(docker image inspect --format '{{.Id}}' "$image:previous" "$image") || return 1
        set -- $images
        [ "$#" -eq 2 ] && [ "$1" = "$2" ] || return 1
    done < "$paths/images"
}

# Pins traffic to the installed app until Compose reports the new replica healthy.
start_rolling_release() {
    local work=$1 old host apps next seconds=${JOURNAL_UPDATE_WAIT:-600}
    old=$(cat "$work/rolling-app")
    host=$(app_hostname "$old") || abort_update "$work" "$(print_text update.app_unhealthy)"
    point_front_door "$host" || abort_update "$work" "$(print_text update.app_unhealthy)"
    if ! start_new_app "$seconds" && ! retry_new_app "$seconds"; then
        abort_update "$work" "$(print_text update.app_unhealthy)"
    fi
    apps=$(docker compose ps -q app) || abort_update "$work" "$(print_text update.app_unhealthy)"
    next=$(other_app "$old" "$apps") || abort_update "$work" "$(print_text update.app_unhealthy)"
    print_text update.app_ready
    printf '%s\n' "$next" > "$work/ready-app"
    write_installed_commit "$2" || abort_update "$work" "$(print_text update.services_not_started)"
    finish_rolling_release "$work"
}

# Switches traffic to the healthy replica, drains the original app and brings the workers onto the same release.
finish_rolling_release() {
    local old next host workers
    old=$(cat "$1/rolling-app")
    next=$(cat "$1/ready-app")
    host=$(app_hostname "$next") || fail "$(print_text update.app_unhealthy)"
    point_front_door "$host" || fail "$(print_text update.app_unhealthy)"
    remove_app "$old" || fail "$(print_text update.services_not_started)"
    point_front_door app || fail "$(print_text update.services_not_started)"
    workers=$(rolling_workers) || fail "$(print_text update.services_not_started)"
    # Service names from Compose are separate arguments.
    if [ -n "$workers" ]; then
        docker compose up -d --no-deps $workers || fail "$(print_text update.services_not_started)"
    fi
    docker compose up -d --no-deps --no-recreate agent-docker || :
    build_agent_images
    rm -f "$1/rolling-app" "$1/ready-app"
}

# Gives the names of the workers that follow the application image after its handover.
rolling_workers() {
    local services service
    services=$(docker compose config --services) || return 1
    for service in $services; do
        case $service in
            queue|turns|signal-listener|background|scheduler|images|copies|long|checks|signins|credentials|tunnel|artifact-viewer)
                printf '%s\n' "$service" ;;
        esac
    done
}

# Removes a failed candidate before restoring the usual app address.
abandon_rolling_release() {
    local old apps app
    old=$(cat "$1/rolling-app")
    apps=$(docker compose ps -a -q app) || return 1
    for app in $apps; do
        [ "$app" = "$old" ] || remove_app "$app" || return 1
    done
    point_front_door app || return 1
    rm -f "$1/rolling-app" "$1/ready-app"
}

# Gives the running app container besides the original one when exactly one joined it.
other_app() {
    local old=$1 apps=$2 app next=
    for app in $apps; do
        [ "$app" != "$old" ] || continue
        [ -z "$next" ] || return 1
        next=$app
    done
    [ -n "$next" ] || return 1
    printf '%s\n' "$next"
}

# Gives a container's DNS name on the front door's network.
app_hostname() {
    docker inspect --format '{{slice .Name 1}}' "$1"
}

# Changes the app destination without replacing the front door's listeners.
point_front_door() {
    docker compose exec -T -e "JOURNAL_APP_HOST=$1" web caddy reload \
        --address "unix/$FRONT_DOOR_SOCKET" --config /etc/caddy/Caddyfile --adapter caddyfile
}

# Stops an app within its configured grace period before removing it.
remove_app() {
    docker inspect --format '{{.Id}}' "$1" >/dev/null 2>&1 || return 0
    docker stop "$1" >/dev/null && docker rm "$1" >/dev/null
}
