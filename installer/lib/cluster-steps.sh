# The steps that put a release of the journal in a cluster, shared by install.sh and update.sh. They work with their
# caller's values: the release, its commit, the registry, the namespace, the context, the address and a private folder.

# The steps of a cluster install: its images, then its namespace and keys with the chart's first stage, and the other
# two, each waited for.
run_cluster_steps() {
    local values
    show_step images "$(print_text install.cluster_step_images)"
    allow_projects_docker "$release"
    provide_cluster_helm
    build_cluster_images "$release" "$registry" "$commit" "$context" "" || build_private_cluster_images ||
        fail "$(print_text install.cluster_images_unbuilt)"
    deliver_cluster_images "$registry" "$commit" "$context" || fail "$(print_text install.cluster_images_unloaded)"
    show_step data "$(print_text install.cluster_step_data)"
    make_cluster_namespace "$namespace" || fail "$(print_text install.cluster_refused namespace "$namespace")"
    write_cluster_keys "$namespace" "$INSTALL_WORK" || fail "$(print_text install.cluster_refused namespace "$namespace")"
    values=$(prepare_cluster_values)
    clear_stuck_data_pods "$namespace" || fail "$(print_text install.cluster_refused namespace "$namespace")"
    start_cluster_stage data
    show_step schema "$(print_text install.cluster_step_schema)"
    start_cluster_stage schema
    show_step serve "$(print_text install.cluster_step_serve)"
    start_cluster_stage serve
    await_certificate "$namespace" > "$INSTALL_WORK/certificate"
    show_step finished ""
}

# Builds the images once more with the key of GitHub's own command, for a private package; fails when it is not signed in.
build_private_cluster_images() {
    local key
    key=$(read_gh_key) || return 1
    build_cluster_images "$release" "$registry" "$commit" "$context" "$key"
}

# Waits up to three minutes for the certificate the cluster's cert-manager fetches for the domain, and prints why when it
# does not come; nothing when it came, or when nothing here fetches one.
await_certificate() {
    local tries=0 reason
    while [ "$tries" -lt 60 ]; do
        case "$(kubectl --request-timeout=15s -n "$1" get certificate journal-tls -o json 2> /dev/null |
            jq -r '[.status.conditions[]? | select(.type == "Ready") | .status] | first // "False"')" in
            True | '') return 0 ;;
        esac
        reason=$(kubectl --request-timeout=15s -n "$1" get orders.acme.cert-manager.io -o json 2> /dev/null |
            jq -r '[.items[] | select(.status.state == "errored" or .status.state == "invalid") | .status.reason // ""] | last // empty')
        [ -z "$reason" ] || break
        tries=$((tries + 1))
        sleep 3
    done
    case "$reason" in
        *rateLimited*) print_text install.certificate_limit time "$(echo "$reason" | sed -n 's/.*retry after \([0-9: -]* UTC\).*/\1/p')" ;;
        ?*) print_text install.certificate_refused reason "$reason" ;;
        *) print_text install.certificate_late ;;
    esac
}

# One stage of the chart, waited for; a part of it that keeps stopping ends the wait, as it never gets ready.
start_cluster_stage() {
    local stage looks=0 stopping
    install_chart_stage "$release/installer/helm/journal" "$namespace" "$values" "$1" &
    stage=$!
    while kill -0 "$stage" 2> /dev/null; do
        sleep 0.2
        looks=$((looks + 1))
        # The parts are looked at after a second, and every five seconds from then on.
        [ "$((looks % 25))" -eq 5 ] || continue
        stopping=$(find_stopping_part "$namespace")
        [ -z "$stopping" ] || end_stopping_stage "$stage" "$stopping"
    done
    wait "$stage" || fail "$(print_text install.cluster_stage_failed namespace "$namespace")"
}

# Ends the stage whose part keeps stopping, and says which part it is with the last it printed.
end_stopping_stage() {
    local pod=${2%% *} part=${2#* }
    stop_process_tree "$1"
    kubectl --request-timeout=15s -n "$namespace" logs "$pod" -c "$part" --previous --tail=8 >&2 || :
    fail "$(print_text install.cluster_part_stopping namespace "$namespace" pod "$pod" part "$part")"
}

# The first pod and the part of it that stopped again and again, as "pod part"; nothing while none does.
find_stopping_part() {
    kubectl --request-timeout=15s -n "$1" get pods -o json 2> /dev/null |
        jq -r --argjson times 4 '[.items[] | .metadata.name as $pod | .status | (.initContainerStatuses // []) + (.containerStatuses // [])
            | .[] | select(.restartCount >= $times and .state.waiting.reason == "CrashLoopBackOff") | "\($pod) \(.name)"] | first // empty' 2> /dev/null || :
}

# A helm 3 on the PATH, downloaded for the install when the machine has none.
provide_cluster_helm() {
    local tools
    tools=$(provide_helm "$private")
    [ -z "$tools" ] || export PATH="$tools:$PATH"
    helm_is_three || fail "$(print_text install.helm_needed)"
}

make_cluster_namespace() {
    kubectl --request-timeout=15s get namespace "$1" > /dev/null 2>&1 ||
        kubectl --request-timeout=15s create namespace "$1" > /dev/null
}

# Looks at what this cluster needs, and writes the chart's values for it: its DNS, the profile its pods get and how the
# domain gets its certificate.
prepare_cluster_values() {
    local dns profile certificate={}
    dns=$(cluster_dns_address) || fail "$(print_text install.cluster_no_dns)"
    profile=$(find_pod_profile "$namespace" "$registry/app:$commit")
    [ -z "${JOURNAL_DOMAIN:-}" ] || certificate=$(find_certificate_values "$release")
    write_cluster_values "$INSTALL_WORK" "$commit" "$address" "$dns" "$profile" "$certificate"
}

# The chart's values of this install as a file, which Helm reads as YAML.
write_cluster_values() {
    local folder=$1 commit=$2 address=$3 dns=$4 profile=$5 certificate=$6
    jq -n --arg dns "$dns" --arg commit "$commit" --arg name "${JOURNAL_NAME:-Agent Journal}" --arg domain "${JOURNAL_DOMAIN:-}" \
        --arg address "$address" --arg port "${JOURNAL_NODE_PORT:-30700}" --arg registry "$registry" \
        --arg cpu "${JOURNAL_AGENTS_MAX_CPU:-}" --arg memory "${JOURNAL_AGENTS_MAX_MEMORY:-}" \
        --arg apparmor "$profile" --argjson certificate "$certificate" -f "$release/installer/cluster-values.jq" > "$folder/values.json"
    echo "$folder/values.json"
}

# Keeps the release and the settings of a cluster install in a folder of this machine, from which update.sh and the updater
# go on; what could not be kept is said in the last lines.
keep_cluster_installation() {
    local folder
    folder=$(print_cluster_folder)
    if [ ! -e "$folder" ]; then
        move_release "$release" "$folder"
    elif [ "$(sed -n 's/^JOURNAL_PLACE=//p' "$folder/.env" 2> /dev/null)" = cluster ]; then
        replace_release_files "$release" "$folder"
    else
        keep_warning "$(print_text install.cluster_folder_taken folder "$folder")"
        return 0
    fi
    (cd "$folder" && write_cluster_settings "$folder" && write_installed_commit "$commit" && install_cluster_updater "$folder") ||
        keep_warning "$(print_text install.no_updater folder "$folder")"
    (cd "$folder" && build_agent_images > /dev/null 2>&1) || :
}

print_cluster_folder() {
    absolute_folder "${JOURNAL_FOLDER:-$HOME/agent-journal-cluster}"
}

# The settings an update needs to put its release in the same cluster, in the same way.
write_cluster_settings() {
    local name
    [ -f .env ] || : > .env
    chmod 600 .env
    set_setting JOURNAL_PLACE cluster
    set_setting COMPOSE_PROJECT_NAME "$(name_installation "$1")"
    set_setting JOURNAL_REPOSITORY "$repository"
    set_setting JOURNAL_BRANCH "$branch"
    set_setting JOURNAL_CLUSTER "$context"
    set_setting JOURNAL_NAMESPACE "$namespace"
    set_setting JOURNAL_ADDRESS "$address"
    for name in $(list_cluster_settings); do
        eval "set_setting $name \"\${$name:-}\""
    done
}

# The settings a cluster install takes as they were given, each empty when it was not.
list_cluster_settings() {
    printf '%s\n' JOURNAL_NAME JOURNAL_DOMAIN JOURNAL_NODE_PORT JOURNAL_IMAGE_REGISTRY JOURNAL_APPARMOR JOURNAL_TLS_SECRET \
        JOURNAL_AGENTS_MAX_CPU JOURNAL_AGENTS_MAX_MEMORY
}

# The updater runs without anyone to type a password, which the k3s of this machine asks of who is no administrator.
install_cluster_updater() {
    ! needs_k3s_rights "$context" || is_admin_without_password || return 1
    install_updater "$1"
}
