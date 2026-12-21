#!/bin/sh
# Shared by update.sh and the updater: reaching the journal that belongs to this folder, in Compose or in a cluster.
#   . scripts/lib/cluster-journal.sh

# Whether the journal of the folder runs in a Kubernetes cluster.
runs_in_cluster() {
    grep -qx 'JOURNAL_PLACE=cluster' "$1/.env" 2> /dev/null
}

# Points kubectl at the cluster of the journal in the folder, with k3s's own configuration in the private folder given when
# there is no other; fails when kubectl now names another cluster, or none that answers.
connect_to_cluster() {
    use_k3s_config "$2"
    [ "$(current_cluster)" = "$(sed -n 's/^JOURNAL_CLUSTER=//p' "$1/.env")" ]
}

# The namespace of the journal in the folder.
print_journal_namespace() {
    sed -n 's/^JOURNAL_NAMESPACE=//p' "$1/.env"
}

# Runs a command in the app of the journal in the current folder.
run_in_app() {
    if runs_in_cluster .; then
        kubectl -n "$(print_journal_namespace .)" exec -i journal-0 -c app -- "$@"
    else
        docker compose exec -T app "$@"
    fi
}
