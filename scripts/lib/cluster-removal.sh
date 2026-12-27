#!/bin/sh
# Takes a journal out of its Kubernetes cluster, or empties it there. Sourced by uninstall.sh and factory-reset.sh, which run in
# the folder the install kept.

load_cluster_libraries() {
    local library
    for library in scripts/lib/settings scripts/lib/random scripts/lib/jq scripts/lib/cluster-journal scripts/lib/cluster-update \
        installer/lib/cluster installer/lib/cluster-steps resources/terminal/lib/texts; do
        # shellcheck disable=SC1090
        . "./$library.sh"
    done
}

# Removes the journal's namespace with everything it holds, its volumes too, and the images it ran.
remove_cluster_journal() {
    local folder=$1 context namespace registry address
    read_cluster_settings
    mkdir -p .update
    connect_to_cluster "$folder" "$folder/.update" || return 1
    kubectl delete namespace "$namespace" --ignore-not-found --timeout=10m
    remove_cluster_images "$(cat .installed-commit)" "$registry" "$context"
    ! needs_k3s_rights "$context" || run_k3s_build "$folder" clear || :
}

# Removes the journal's volumes, with the database, the logins and the agents' work, and starts it anew on empty ones.
reset_cluster_journal() {
    local folder=$1 context namespace registry address values stage commit INSTALL_WORK=$1/.update
    commit=$(cat .installed-commit)
    read_cluster_settings
    mkdir -p "$INSTALL_WORK"
    connect_to_cluster "$folder" "$INSTALL_WORK" || return 1
    PATH=$(add_tools "$(provide_jq "$INSTALL_WORK")")
    provide_cluster_helm "$INSTALL_WORK"
    values=$(prepare_cluster_values "$folder" "$namespace" "$registry" "$commit" "$address")
    kubectl -n "$namespace" scale statefulset journal postgres redis --replicas=0
    ! kubectl -n "$namespace" get deployment app > /dev/null 2>&1 || kubectl -n "$namespace" scale deployment app --replicas=0
    kubectl -n "$namespace" wait pod -l 'journal-role in (journal,app,postgres,redis)' --for=delete --timeout=10m
    kubectl -n "$namespace" delete pvc --all --timeout=5m
    for stage in data schema serve; do
        install_chart_stage "$folder/installer/helm/journal" "$namespace" "$values" "$stage" || return 1
    done
}

fail() {
    echo "$1" >&2
    exit 1
}
