#!/bin/sh
# Updates a journal that runs in a Kubernetes cluster. Sourced by update.sh, whose lock, download, waiting and texts it uses,
# with installer/lib/cluster.sh and cluster-steps.sh of the release that does the update.

# Builds the downloaded release, gives the cluster its images and puts it in place of the one that runs, once no work runs
# and the database is backed up; the old release goes on when any step fails.
run_cluster_update() {
    local folder=$1 work=$2 lock=$3 installed=$4 release commit context namespace registry address values key
    local INSTALL_WORK=$2
    release=$work/candidate
    commit=$(cat "$work/target")
    read_cluster_settings
    connect_to_cluster "$folder" "$work" || fail "$(print_text update.cluster_silent context "$context")"
    builds_without_docker "$context" || require_docker
    PATH=$(add_tools "$(provide_jq "$work")")
    provide_cluster_helm "$work"
    allow_projects_docker "$release"
    make_build_space "$work"
    mark_phase "$lock" "build $commit"
    print_text update.building
    key=$(read_github_key) || key=
    build_cluster_images "$release" "$registry" "$commit" "$context" "$key" || fail "$(print_text update.image_not_built)"
    deliver_cluster_images "$registry" "$commit" "$context" || fail "$(print_text install.cluster_images_unloaded)"
    values=$(prepare_cluster_values "$release" "$namespace" "$registry" "$commit" "$address")
    # Without its database the journal runs no work and cannot say so.
    if database_answers "$namespace"; then
        ensure_idle "${JOURNAL_UPDATE_WORK_WAIT:-1800}" || stop_for_work "$?"
    else
        repair_cluster_database "$release" "$namespace" "$values"
    fi
    mark_phase "$lock" "backup $commit"
    back_up_cluster_database "$namespace" "$folder/backups" "$installed" ||
        abort_cluster_update "$(print_text update.backup_failed)" "$commit" "$registry" "$context"
    mark_phase "$lock" "start $commit"
    print_text update.restarting
    start_cluster_release "$release" "$namespace" "$values" ||
        abort_cluster_update "$(print_text update.cluster_not_started)" "$commit" "$registry" "$context"
    build_agent_images
    swap_in_candidate "$work"
    write_installed_commit "$commit"
    remove_cluster_images "$installed" "$registry" "$context"
    clear_old_dumps "$folder/backups"
    clear_work "$work"
    print_text update.updated tip "$commit"
}

# The settings the install wrote for the updates after it, from the .env of this folder.
read_cluster_settings() {
    local name
    for name in $(list_cluster_settings); do
        export "$name=$(read_setting "$name")"
    done
    context=$(read_setting JOURNAL_CLUSTER)
    namespace=$(read_setting JOURNAL_NAMESPACE)
    address=$(read_setting JOURNAL_ADDRESS)
    registry=${JOURNAL_IMAGE_REGISTRY:-docker.io/journal}
}

# The PATH with the folder of a downloaded tool before it, when there is one.
add_tools() {
    printf '%s\n' "${1:+$1:}$PATH"
}

# Ends the update for work that goes on; when nobody knows whether any runs, that is written already.
stop_for_work() {
    [ "$1" -eq 1 ] || exit 1
    fail "$(print_text update.work_started)"
}

# Whether the database lets somebody in within ten seconds; one that hangs accepts the connection and never answers.
database_answers() {
    kubectl -n "$1" exec postgres-0 -- env PGCONNECT_TIMEOUT=10 psql -U postgres -Atc 'select 1' > /dev/null 2>&1
}

# Starts the database again as the new release describes it, on the volume it has. Its pod goes, as the cluster waits for
# a pod that never gets ready before it replaces it: repair_cluster_database <release> <namespace> <file with the values>
repair_cluster_database() {
    local namespace=$2
    print_text update.database_silent
    helm template journal "$1/installer/helm/journal" --namespace "$namespace" --values "$3" \
        --set-string stage=update --show-only templates/data.yaml | kubectl -n "$namespace" apply -f - > /dev/null
    kubectl -n "$namespace" delete pod postgres-0 --ignore-not-found > /dev/null
    kubectl -n "$namespace" rollout status statefulset/postgres --timeout=10m > /dev/null && database_answers "$namespace" ||
        fail "$(print_text update.database_still_silent namespace "$namespace")"
}

# A packed dump of the database as the old release left it, kept in the backups folder; fails when none could be made:
#   back_up_cluster_database <namespace> <folder> <commit of the old release>
back_up_cluster_database() {
    local file
    file=$2/$(date +%Y%m%d-%H%M%S)-$3.sql
    mkdir -p "$2" || return 1
    print_text update.backing_up file "$file"
    kubectl -n "$1" exec postgres-0 -- pg_dump -U postgres -d journal > "$file" || {
        rm -f -- "$file"
        return 1
    }
    pack_dump "$file"
}

# Migrates the database and starts the new release: a copy of the app beside the one that runs first, and then the pod with
# the agents, so one of the two always answers. A release that does not start makes way for the one before it,
# and this then fails: start_cluster_release <release> <namespace> <file with the values>
start_cluster_release() {
    local namespace=$2 before
    clear_stopped_stage "$namespace" || return 1
    before=$(read_chart_revision "$namespace") || return 1
    ! start_cluster_stages "$1/installer/helm/journal" "$namespace" "$3" || return 0
    print_cluster_state "$namespace"
    clear_stopped_stage "$namespace"
    helm rollback journal "$before" --namespace "$namespace" --wait --timeout 20m ||
        print_text update.services_not_restarted >&2
    return 1
}

# Both stages of an update: start_cluster_stages <chart> <namespace> <file with the values>
start_cluster_stages() {
    install_chart_stage "$1" "$2" "$3" beside && install_chart_stage "$1" "$2" "$3" update
}

read_chart_revision() {
    helm status journal --namespace "$1" -o json | jq -r '.version'
}

# What the pods say of themselves, for the update's log, before they go.
print_cluster_state() {
    kubectl --request-timeout=15s -n "$1" get pods >&2 || :
    kubectl --request-timeout=15s -n "$1" logs -l journal-role=migrate --tail=50 >&2 || :
}

# Ends the update with the reason, and takes the images of the release it brought away again:
#   abort_cluster_update <reason> <commit> <registry> <context>
abort_cluster_update() {
    print_text update.failed reason "$1" >&2
    print_text update.old_release_back commit "$(read_installed_commit)" >&2
    [ "$2" = "$(read_installed_commit)" ] || remove_cluster_images "$2" "$3" "$4"
    clear_old_dumps backups
    release_new_work
    exit 1
}

# Takes the images of a release that no longer runs, or never did, off this machine and out of its k3s:
#   remove_cluster_images <commit> <registry> <context>
remove_cluster_images() {
    local image root=
    [ "$(id -u)" -eq 0 ] || root=sudo
    for image in app credentials web hooks; do
        docker image rm "$2/$image:$1" > /dev/null 2>&1 || :
        ! needs_k3s_rights "$3" || $root k3s ctr images rm "$2/$image:$1" > /dev/null 2>&1 || :
    done
    docker builder prune -af --filter until=168h > /dev/null 2>&1 || :
}
