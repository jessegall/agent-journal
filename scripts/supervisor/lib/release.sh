#!/bin/sh
# Fetches only the enrolled branch and stages its ordinary build inputs.

verify_release() (
    local repository branch git_binary commit installed staging
    [ -e "$base/repository" ] || return 0
    require_private_script "$base/lib/release.sh"
    repository=$(read_setting "$base/repository") || return
    branch=$(read_setting "$base/branch") || return
    git_binary=$(read_setting "$instance/git") || return
    require_executable "$git_binary"
    case "$repository" in
        https://?*/*) ;;
        *) return 1 ;;
    esac
    case "$repository" in *[!a-zA-Z0-9._:/-]* | *://-* | *//../* | */../*) return 1 ;; esac
    case "$branch" in '' | -* | *[!a-zA-Z0-9./_-]*) return 1 ;; esac
    release_git check-ref-format "refs/heads/$branch" || return
    commit=$(read_branch_tip) || return
    installed=$(read_setting "$state/installed-commit") || return
    [ "$commit" != "$installed" ] || return 0
    [ ! -e "$state/failed-$commit" ] || return 0
    [ ! -e "$state/development" ] || return 0

    staging=$(mktemp -d "$instance/release.XXXXXXXX") || return
    trap 'rm -rf "$staging"' 0
    release_git init --bare "$staging/git" >/dev/null || return
    release_git --git-dir "$staging/git" fetch --no-tags --no-recurse-submodules "$repository" "$commit" || return
    [ "$(release_git --git-dir "$staging/git" rev-parse --verify 'FETCH_HEAD^{commit}')" = "$commit" ] || return 1
    [ "$(read_branch_tip)" = "$commit" ] || return 1
    verify_database || return
    migration_mode > "$staging/mode" || return
    stage_inputs || return
    build_runtime || return
    prepare_release || return
    reconcile_release
)

release_git() {
    env -i PATH=/usr/bin:/bin HOME="$instance" GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null GIT_TERMINAL_PROMPT=0 \
        "$git_binary" -c protocol.allow=never -c protocol.https.allow=always "$@"
}

read_branch_tip() {
    local result commit reference
    reference=refs/heads/$branch
    result=$(release_git ls-remote --exit-code --refs "$repository" "$reference") || return
    commit=${result%%"$(printf '\t')"*}
    [ "$result" = "$commit$(printf '\t')$reference" ] || return 1
    case "$commit" in '' | *[!0-9a-f]*) return 1 ;; esac
    [ "${#commit}" -eq 40 ] || [ "${#commit}" -eq 64 ] || return
    printf '%s\n' "$commit"
}

stage_inputs() {
    local tree mode object name tab destination
    tree=$staging/tree
    tab=$(printf '\t')
    release_git --git-dir "$staging/git" ls-tree -r --full-tree "$commit" > "$tree" || return
    mkdir "$staging/code" || return
    while IFS="$tab" read -r mode name; do
        case "$name" in
            '' | /* | *[!a-zA-Z0-9_./-]* | ../* | */../* | */.. | */./* | *//* ) return 1 ;;
        esac
        case "$mode" in
            '100644 blob '* | '100755 blob '*) ;;
            *) return 1 ;;
        esac
        case "$name" in
            app/* | bootstrap/* | config/* | database/* | domain/* | lang/* | packages/* | public/* | resources/* | routes/* | artisan | composer.json | composer.lock | package.json | package-lock.json | tsconfig.json | vite.config.ts | vite.domains.ts) ;;
            *) continue ;;
        esac
        case "$name" in
            .env | */.env | */.env.* | */.git | */.git/* | */.docker/* | */Dockerfile) continue ;;
        esac
        object=${mode##* }
        case "$object" in '' | *[!0-9a-f]*) return 1 ;; esac
        destination=$staging/code/$name
        [ ! -e "$destination" ] || return 1
        mkdir -p "$(dirname "$destination")" || return
        release_git --git-dir "$staging/git" cat-file blob "$object" > "$destination" || return
        printf '%s\t%s\n' "$object" "$name" >> "$staging/inputs" || return
    done < "$tree"
    [ -s "$staging/inputs" ]
}

build_runtime() {
    local service policy recipe files input expected image
    [ -d "$base/builds" ] || return 1
    require_private_folder "$base/builds"
    mkdir "$staging/images" || return
    for service in app share web; do
        policy=$base/builds/$service
        require_private_folder "$policy"
        recipe=$policy/Dockerfile
        files=$policy/inputs
        require_private_file "$recipe"
        require_private_file "$files"
        input=$(build_input_id "$files" "$recipe") || return
        expected=unbuilt
        if [ -e "$state/build-$service" ]; then
            expected=$(read_setting "$state/build-$service") || return
        fi
        if [ "$input" = "$expected" ]; then
            image=$(read_setting "$state/image-$service") || return
        else
            image=$(build_image "$service" "$recipe" "$files") || return
        fi
        case "$image" in sha256:*) verify_container_id "${image#sha256:}" || return 1 ;; *) return 1 ;; esac
        printf '%s\n%s\n' "$image" "$input" > "$staging/images/$service" || return
    done
}

build_input_id() {
    local files=$1 recipe=$2 recipe_id
    recipe_id=$(release_git hash-object -- "$recipe") || return
    {
        printf '%s\n' "$recipe_id"
        awk 'FNR == NR { included[$0] = 1; next }
            { for (path in included) if ($2 == path || index($2, path "/") == 1) { print; break } }
        ' "$files" "$staging/inputs"
    } | release_git hash-object --stdin
}

build_image() {
    local service=$1 recipe=$2 files=$3 context name object path
    context=$staging/context-$service
    mkdir "$context" || return
    while IFS="$(printf '\t')" read -r object name; do
        while IFS= read -r path; do
            case "$name" in
                "$path" | "$path"/*)
                    mkdir -p "$context/$(dirname "$name")" || return
                    cp "$staging/code/$name" "$context/$name" || return
                    break
                    ;;
            esac
        done < "$files"
    done < "$staging/inputs"
    cp "$recipe" "$context/Dockerfile" || return
    run_docker build --quiet --file "$context/Dockerfile" "$context"
}

migration_mode() {
    local baseline changes status file mode tab
    baseline=$(read_setting "$state/database-baseline") || return
    if [ "$baseline" = empty ]; then
        printf '%s\n' migrate
        return
    fi
    case "$baseline" in '' | *[!0-9a-f]*) return 1 ;; esac
    [ "${#baseline}" -eq "${#commit}" ] || return 1
    release_git --git-dir "$staging/git" fetch --no-tags --no-recurse-submodules "$repository" "$baseline" || return
    changes=$(release_git --git-dir "$staging/git" diff --no-renames --name-status "$baseline" "$commit") || return
    mode=skip
    tab=$(printf '\t')
    while IFS="$tab" read -r status file; do
        case "$file" in
            database/migrations/* | Database/Migrations/* | */database/migrations/* | */Database/Migrations/*)
                case "$status" in
                    A) mode=migrate ;;
                    *) printf '%s\n' migrate:fresh; return ;;
                esac
                ;;
        esac
    done <<EOF
$changes
EOF
    printf '%s\n' "$mode"
}

prepare_release() {
    local previous rendered candidate app share web service version
    previous=$(read_setting "$state/runtime-config") || return
    candidate=$staging/runtime.yaml
    app=$(sed -n '1p' "$staging/images/app") || return
    share=$(sed -n '1p' "$staging/images/share") || return
    web=$(sed -n '1p' "$staging/images/web") || return
    printf '%s\000' "$previous" "$app" "$share" "$web" | runtime_tool release > "$candidate" || return
    rendered=$(runtime_compose_file "$candidate" '' config --format json) || return
    printf '%s\000' "$previous" "$rendered" "$app" "$share" "$web" | runtime_tool verify-release || return
    [ "$(read_branch_tip)" = "$commit" ] || return 1
    require_release_gate || return

    version=$state/release
    [ ! -e "$version" ] || return 1
    mkdir "$version" || return
    cp "$candidate" "$version/runtime.yaml" || return
    cp "$staging/mode" "$version/mode" || return
    for service in app share web; do
        cp "$staging/images/$service" "$version/$service" || return
    done
    printf '%s\n' "$rendered" > "$version/config" || return
    printf '%s\n' "$commit" > "$version/commit" || return
    printf '%s\n' "$installed" > "$version/previous" || return
    if [ -s "$instance/status-folder" ]; then
        release_git --git-dir "$staging/git" log -1 --format=%s "$commit" > "$version/subject" || return
        date -u +%FT%TZ > "$version/started" || return
    fi
    read_setting "$state/database-baseline" > "$version/database-baseline" || return
    write_checkpoint release-pending prepared || return
    publish_release_status installing || write_state observation-status unavailable
}

verify_database() {
    local enrolled actual
    enrolled=$(read_setting "$state/database-identity") || return
    actual=$(read_database 'SELECT system_identifier, current_database(), oid FROM pg_control_system(), pg_database WHERE datname=current_database()') || return
    [ -n "$actual" ] && [ "$enrolled" = "$actual" ]
}

read_database() {
    runtime_compose exec -T postgres sh -ec '
        exec psql -X -A -t -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "$1"
    ' sh "$1"
}

require_release_gate() {
    local admitted lock
    if [ -f "$state/bootstrap-lock-identity" ]; then
        [ "$(read_setting "$state/session-admission")" = denied ] || return 1
        lock=$(read_setting "$state/bootstrap-lock-identity") || return
        [ "$lock" = "$(read_file_identity "$instance/export-lock")" ]
        return
    fi
    admitted=$(read_setting "$state/release-boundary") || return
    lock=$(read_setting "$state/session-lock-identity") || return
    [ "$admitted" = "$generation:$engine" ] && [ "$lock" = "$(read_file_identity "$instance/export-lock")" ]
}

reconcile_release() (
    local version stage mode commit attempt flock lock
    require_release_gate || return
    lock=$instance/export-lock
    require_private_file "$lock"
    flock=$(read_setting "$instance/flock") || return
    require_executable "$flock"
    exec 9< "$lock"
    "$flock" -x -n 9 || return
    stage=$(read_setting "$state/release-pending") || return
    version=$state/release
    case "$stage" in
        published | restored) release_admission; return ;;
    esac
    require_private_folder "$version"
    mode=$(read_setting "$version/mode") || return
    commit=$(read_setting "$version/commit") || return
    attempt=journal-migrate-$instance_id-${commit%"${commit#????????????????}"}
    case "$stage" in
        prepared) prepare_migration || return ;;
        issued | database-complete | promoted) ;;
        restoring) restore_runtime; return ;;
        *) return 1 ;;
    esac

    stage=$(read_setting "$state/release-pending") || return
    if [ "$stage" = issued ]; then
        verify_migration || return
        write_state database-baseline "$commit" || return
        write_checkpoint release-pending database-complete || return
    fi
    stage=$(read_setting "$state/release-pending") || return
    if [ "$stage" = database-complete ]; then
        if ! promote_runtime; then
            write_checkpoint release-pending restoring || return
            restore_runtime
            return
        fi
    fi
    finish_release
)

prepare_migration() {
    write_checkpoint session-admission denied && write_checkpoint runtime-admission denied || return
    drain_runtime || return
    verify_database || return

    save_database || return
    queue_digest > "$version/queue-digest" || return
    if [ "$mode" = skip ]; then
        write_state database-baseline "$commit" && write_checkpoint release-pending database-complete
        return
    fi
    case "$mode" in migrate | migrate:fresh) ;; *) return 1 ;; esac
    write_checkpoint release-pending issued || return
    runtime_compose_file "$version/runtime.yaml" '' run --name "$attempt" --no-deps -T app \
        php artisan "$mode" --force >/dev/null || return
}

queue_digest() {
    local digest ready delayed
    ready=$version/.queue-ready
    delayed=$version/.queue-delayed
    runtime_compose exec -T redis redis-cli --raw LRANGE queues:default 0 -1 > "$ready" || return
    runtime_compose exec -T redis redis-cli --raw ZRANGE queues:default:delayed 0 -1 WITHSCORES > "$delayed" || return
    digest=$(openssl dgst -sha256 -r "$ready" "$delayed") || return
    printf '%s\n' "$digest" | cut -d ' ' -f 1
}

verify_queue() {
    local enrolled actual
    enrolled=$(read_setting "$version/queue-digest") || return
    actual=$(queue_digest) || return
    [ "$actual" = "$enrolled" ]
}

drain_runtime() {
    local service id status clients reserved configured
    configured=$(runtime_compose config --services) || return
    for service in web dispatcher scheduler ticker queue app reverb share; do
        verify_list_member "$service" "$configured" || continue
        id=$(runtime_compose ps --all -q "$service") || return
        [ -n "$id" ] || continue
        verify_container_id "$id" && verify_container "$service" "$id" || return 1
        status=$(read_container_status "$id") || return
        case "$status" in exited | created) continue ;; esac
        run_docker stop --time 120 "$id" >/dev/null || return
        [ "$(read_container_status "$id")" = exited ] || return 1
    done
    clients=$(read_database "SELECT count(*) FROM pg_stat_activity WHERE datname=current_database() AND backend_type='client backend' AND pid<>pg_backend_pid()") || return
    reserved=$(runtime_compose exec -T redis redis-cli --raw ZCARD queues:default:reserved) || return
    [ "$clients" = 0 ] && [ "$reserved" = 0 ]
}

save_database() {
    runtime_compose exec -T postgres sh -ec '
        exec pg_dump --format=custom -U "$POSTGRES_USER" -d "$POSTGRES_DB"
    ' > "$version/database.dump" &&
        [ -s "$version/database.dump" ] &&
        read_database_manifest > "$version/database-manifest" &&
        hash_snapshot > "$version/database-digest" &&
        sync
}

hash_snapshot() {
    local digest
    digest=$(openssl dgst -sha256 -r < "$version/database.dump") || return
    printf '%s\n' "${digest%% *}"
}

read_database_manifest() {
    local baseline
    baseline=$(read_setting "$version/database-baseline") || return
    if [ "$baseline" = empty ]; then
        printf '%s\n' empty
        return
    fi

    read_database 'SELECT migration FROM migrations ORDER BY migration' &&
        read_database 'SELECT id FROM users ORDER BY id' &&
        read_database 'SELECT id, agent_id FROM agent_sessions ORDER BY id'
}

verify_migration() {
    local container_state migration_history
    container_state=$(run_docker inspect --type container --format \
        '{{.State.Status}} {{.State.ExitCode}} {{index .Config.Labels "com.docker.compose.project"}} {{index .Config.Labels "com.docker.compose.service"}} {{.Image}}' "$attempt") || return
    [ "$container_state" = "exited 0 $project app $(sed -n '1p' "$version/app")" ] || return 1
    verify_database || return
    migration_history=$(read_database 'SELECT migration FROM migrations ORDER BY migration') || return
    [ -n "$migration_history" ] || return 1
    printf '%s\n' "$migration_history" > "$version/migration-history"
}

promote_runtime() (
    local rendered service id identity configured image specification override
    specification=$version/runtime.yaml
    override=
    rendered=$(runtime_compose config --format json) || return
    [ "$rendered" = "$(read_setting "$version/config")" ] || return 1
    configured=$(runtime_compose config --services) || return
    verify_queue || return
    mkdir -p "$version/services" || return
    runtime_compose run --rm --no-deps -T app php artisan projects:local-provision || return
    runtime_compose run --rm --no-deps -T app php artisan profile:activate || return
    for service in app share reverb queue dispatcher scheduler ticker web; do
        verify_list_member "$service" "$configured" || continue
        runtime_compose up -d --no-deps --wait "$service" >/dev/null || return
        id=$(runtime_compose ps --all -q "$service") || return
        verify_container_id "$id" && await_health "$id" || return
        image=$(run_docker inspect --type container --format '{{.Image}}' "$id") || return
        case "$service" in
            web | share) [ "$image" = "$(sed -n '1p' "$version/$service")" ] || return 1 ;;
            *) [ "$image" = "$(sed -n '1p' "$version/app")" ] || return 1 ;;
        esac
        identity=$(read_container_identity "$id") || return
        printf '%s\n' "$identity" > "$version/services/$service" || return
        printf '%s\n' "$id" > "$version/services/$service-id" || return
    done
    if verify_list_member web "$configured"; then
        verify_front_door || return
    fi
    write_checkpoint release-pending promoted
)

verify_front_door() {
    local service_path
    for service_path in up login; do
        runtime_compose exec -T web wget -q -O /dev/null "http://127.0.0.1:54700/$service_path" || return
    done
}

finish_release() {
    local service image input expected file
    [ "$(read_setting "$state/release-pending")" = promoted ] || return 1
    for service in app share web; do
        { IFS= read -r image && IFS= read -r input; } < "$version/$service" || return
        write_state "image-$service" "$image" && write_state "build-$service" "$input" || return
    done
    for file in "$version/services/"*; do
        service=${file##*/}
        expected=$(read_setting "$file") || return
        printf '%s\n' "$expected" > "$inventory/.$service.$$" || return
        mv -f "$inventory/.$service.$$" "$inventory/$service" || return
    done
    write_state serving-spec "$(read_setting "$version/runtime.yaml")" || return
    write_state runtime-config "$(read_setting "$version/config")" || return
    write_checkpoint installed-commit "$commit" || return
    write_checkpoint release-result "$commit" && write_checkpoint release-pending published || return
    publish_release_status done || write_state observation-status unavailable
    release_admission
}

restore_runtime() {
    local service id baseline actual expected configured
    configured=$(runtime_compose config --services) || return
    for service in web dispatcher scheduler ticker queue app reverb share; do
        verify_list_member "$service" "$configured" || continue
        id=$(runtime_compose_file "$version/runtime.yaml" '' ps --all -q "$service") || return
        [ -n "$id" ] || continue
        verify_container_id "$id" || return 1
        run_docker stop --time 120 "$id" >/dev/null || return
        [ "$(read_container_status "$id")" = exited ] || return 1
    done
    verify_database || return
    baseline=$(read_setting "$version/database-baseline") || return
    if [ "$baseline" = empty ]; then
        return 1
    fi
    require_private_file "$version/database.dump"
    [ "$(hash_snapshot)" = "$(read_setting "$version/database-digest")" ] || return 1
    restore_database || return
    actual=$(read_database_manifest) || return
    expected=$(read_setting "$version/database-manifest") || return
    [ "$actual" = "$expected" ] || return 1
    verify_queue || return
    for service in app share reverb queue dispatcher scheduler ticker web; do
        verify_list_member "$service" "$configured" || continue
        runtime_compose up -d --no-deps --wait "$service" >/dev/null || return
        id=$(runtime_compose ps --all -q "$service") || return
        verify_container_id "$id" && verify_container_specification "$service" "$id" && await_health "$id" || return 1
        record_service_identity "$service" "$id" || return
    done
    if verify_list_member web "$configured"; then
        verify_front_door || return
    fi
    verify_database || return
    write_state database-baseline "$baseline" || return
    write_checkpoint "failed-$commit" promotion || return
    write_checkpoint release-result "$commit" && write_checkpoint release-pending restored || return
    release_admission
}

release_admission() {
    local result
    result=$(read_setting "$state/release-result") || return
    case "$result" in '' | *[!0-9a-f]*) return 1 ;; esac
    if [ -e "$version" ]; then
        mv "$version" "$state/release-$result" || return
    fi
    require_private_folder "$state/release-$result"
    [ "$(read_setting "$state/release-$result/commit")" = "$result" ] || return 1
    write_checkpoint runtime-admission open || return
    if [ ! -e "$state/session-interface-denied" ]; then
        write_checkpoint session-admission open || return
    fi
    write_checkpoint healthy "$(read_setting "$state/installed-commit")" || return
    rm -f "$state/release-pending" "$state/bootstrap-lock-identity"
}

restore_database() {
    local sql
    sql=$version/restore.sql
    printf '%s\n' 'DROP SCHEMA public CASCADE;' > "$sql" || return
    runtime_compose exec -T postgres pg_restore --exit-on-error --no-owner --no-acl --file=- \
        < "$version/database.dump" >> "$sql" || return
    runtime_compose exec -T postgres sh -ec '
        exec psql -X -v ON_ERROR_STOP=1 --single-transaction -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f -
    ' < "$sql" || return
    rm -f "$sql"
}
