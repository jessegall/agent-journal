#!/bin/sh
# Shared by update.sh and the updater: reaching the journal that belongs to this folder, in Compose or in a cluster.
#   . scripts/lib/settings.sh; . scripts/lib/cluster-journal.sh

# Whether the journal of the folder runs in a Kubernetes cluster.
runs_in_cluster() {
    grep -qx 'JOURNAL_PLACE=cluster' "$1/.env" 2> /dev/null
}

# Points kubectl at the cluster of the journal in the folder, with k3s's own configuration in the private folder given when
# there is no other; fails when kubectl now names another cluster, or none that answers.
connect_to_cluster() {
    use_k3s_config "$2"
    [ "$(current_cluster)" = "$(read_setting JOURNAL_CLUSTER "$1")" ]
}

# The namespace of the journal in the folder.
print_journal_namespace() {
    read_setting JOURNAL_NAMESPACE "$1"
}

# Runs a command in the app of the journal in the current folder.
run_in_app() {
    if runs_in_cluster .; then
        kubectl -n "$(print_journal_namespace .)" exec -i journal-0 -c app -- "$@"
    else
        docker compose exec -T app "$@"
    fi
}

# Copies the releases of plugins that only the running app holds to the uploads volume: keep_plugin_releases <release>.
# A journal whose app does not run holds nothing that can be copied.
keep_plugin_releases() {
    run_in_app sh -s < "$1/scripts/lib/keep-plugin-releases.sh" > /dev/null || ! run_in_app true > /dev/null 2>&1
}
