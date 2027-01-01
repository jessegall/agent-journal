# The steps that put a release of the journal in a cluster, shared by install.sh, update.sh and the removal.

# The steps of a cluster install: its images, then its namespace and keys with the chart's first stage, and the other
# two, each waited for.
run_cluster_steps() {
    local install="$1" release commit registry context namespace values
    release=$(read_value "$install" release)
    commit=$(read_value "$install" commit)
    registry=$(read_value "$install" registry)
    context=$(read_value "$install" context)
    namespace=$(read_value "$install" namespace)
    show_step images "$(print_text install.cluster_step_images)"
    allow_projects_docker "$release"
    provide_cluster_helm "$(read_value "$install" private)"
    ! needs_k3s_rights "$context" || has_k3s_room "$BUILD_SPACE_NEEDED" || fail "$(print_disk_refusal install.no_space)"
    run_in_disk_room "$context" build_cluster_images "$release" "$registry" "$commit" "$context" "" ||
        { [ ! -f "$INSTALL_WORK/disk-full" ] &&
            run_in_disk_room "$context" build_private_cluster_images "$release" "$registry" "$commit" "$context"; } ||
        fail "$(print_unbuilt install.no_space install.cluster_images_unbuilt)"
    # The names are words of their own.
    # shellcheck disable=SC2046
    run_in_disk_room "$context" deliver_cluster_images "$context" $(list_cluster_images "$release" "$registry" "$commit") ||
        fail "$(print_unbuilt install.no_space install.cluster_images_unloaded)"
    show_step data "$(print_text install.cluster_step_data)"
    make_cluster_namespace "$namespace" || fail "$(print_text install.cluster_refused namespace "$namespace")"
    write_cluster_keys "$namespace" "$INSTALL_WORK" || fail "$(print_text install.cluster_refused namespace "$namespace")"
    values=$(prepare_cluster_values "$release" "$namespace" "$registry" "$commit" "$(read_value "$install" address)")
    clear_stuck_data_pods "$namespace" || fail "$(print_text install.cluster_refused namespace "$namespace")"
    start_cluster_stage "$release" "$namespace" "$values" data
    show_step schema "$(print_text install.cluster_step_schema)"
    start_cluster_stage "$release" "$namespace" "$values" schema
    show_step serve "$(print_text install.cluster_step_serve)"
    start_cluster_stage "$release" "$namespace" "$values" serve
    await_certificate "$namespace" > "$INSTALL_WORK/certificate"
    show_step finished ""
}

# Builds the images once more with the key of GitHub's own command, for a private package; fails when it is not signed in.
build_private_cluster_images() {
    local key
    key=$(read_gh_key) || return 1
    build_cluster_images "$1" "$2" "$3" "$4" "$key"
}

# Waits up to three minutes for the certificate the cluster's cert-manager fetches for the domain, and prints why when it
# does not come; nothing when it came, or when nothing here fetches one.
await_certificate() {
    local tries=0 reason
    while [ "$tries" -lt 60 ]; do
        case "$(kubectl --request-timeout=15s -n "$1" get certificate journal-tls -o json 2> /dev/null |
            HOME=/dev/null jq -r '[.status.conditions[]? | select(.type == "Ready") | .status] | first // "False"')" in
            True | '') return 0 ;;
        esac
        reason=$(kubectl --request-timeout=15s -n "$1" get orders.acme.cert-manager.io -o json 2> /dev/null |
            HOME=/dev/null jq -r '[.items[] | select(.status.state == "errored" or .status.state == "invalid") | .status.reason // ""] | last // empty')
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

# One stage of the chart, waited for; a part of it that keeps stopping, or finds no room, ends the wait, as it never gets
# ready:
#   start_cluster_stage <release> <namespace> <file with the chart's values> <stage>
start_cluster_stage() {
    local namespace=$2 stage looks=0 stopping waiting
    install_chart_stage "$1/installer/helm/journal" "$namespace" "$3" "$4" &
    stage=$!
    while kill -0 "$stage" 2> /dev/null; do
        sleep 0.2
        looks=$((looks + 1))
        # The parts are looked at after a second, and every five seconds from then on.
        [ "$((looks % 25))" -eq 5 ] || continue
        stopping=$(find_stopping_part "$namespace")
        [ -z "$stopping" ] || end_stopping_stage "$stage" "$stopping" "$namespace"
        waiting=$(find_pod_without_room "$namespace")
        [ -z "$waiting" ] || end_waiting_stage "$stage" "$waiting" || fail "$(print_text install.cluster_stage_failed namespace "$namespace")"
    done
    wait "$stage" || fail "$(print_text install.cluster_stage_failed namespace "$namespace")"
}

# Ends the stage whose part keeps stopping, and says which part it is with the last it printed.
end_stopping_stage() {
    local pod=${2%% *} part=${2#* } namespace=$3
    stop_process_tree "$1"
    kubectl --request-timeout=15s -n "$namespace" logs "$pod" -c "$part" --previous --tail=8 >&2 || :
    fail "$(print_text install.cluster_part_stopping namespace "$namespace" pod "$pod" part "$part")"
}

# The first pod and the part of it that stopped again and again, as "pod part"; nothing while none does.
find_stopping_part() {
    kubectl --request-timeout=15s -n "$1" get pods -o json 2> /dev/null |
        HOME=/dev/null jq -r --argjson times 4 '[.items[] | .metadata.name as $pod | .status | (.initContainerStatuses // []) + (.containerStatuses // [])
            | .[] | select(.restartCount >= $times and .state.waiting.reason == "CrashLoopBackOff") | "\($pod) \(.name)"] | first // empty' 2> /dev/null || :
}

# A helm 3 on the PATH, downloaded into that folder when the machine has none.
provide_cluster_helm() {
    local tools
    tools=$(provide_helm "$1")
    [ -z "$tools" ] || export PATH="$tools:$PATH"
    helm_is_three || fail "$(print_text install.helm_needed)"
}

make_cluster_namespace() {
    kubectl --request-timeout=15s get namespace "$1" > /dev/null 2>&1 ||
        kubectl --request-timeout=15s create namespace "$1" > /dev/null
}

# Looks at what this cluster needs, and writes the chart's values for it: its DNS, the profile its pods get, how the domain
# gets its certificate and what the journal has set aside. Prints the file with the values, which Helm reads as YAML:
#   prepare_cluster_values <release> <namespace> <registry> <commit> <address>
prepare_cluster_values() {
    local release=$1 registry=$3 commit=$4 dns profile app_tag certificate={}
    app_tag=$(print_app_tag "$release" "$commit")
    dns=$(cluster_dns_address) || fail "$(print_text install.cluster_no_dns)"
    profile=$(find_pod_profile "$2" "$registry/app:$app_tag")
    [ -z "${JOURNAL_DOMAIN:-}" ] || certificate=$(find_certificate_values "$release")
    HOME=/dev/null jq -n --arg viewer_build "$(print_viewer_build "$release")" --arg dns "$dns" --arg commit "$commit" --arg app_tag "$app_tag" --arg name "${JOURNAL_NAME:-Agent Journal}" --arg domain "${JOURNAL_DOMAIN:-}" \
        --arg address "$5" --arg port "${JOURNAL_NODE_PORT:-30700}" --arg registry "$registry" \
        --arg cpu "${JOURNAL_AGENTS_MAX_CPU:-}" --arg memory "${JOURNAL_AGENTS_MAX_MEMORY:-}" \
        --arg apparmor "$profile" --argjson certificate "$certificate" --argjson room "$(read_cluster_room "$release" "$2")" \
        --argjson amounts "$(cat "$release/installer/cluster-amounts.json")" --arg priority "$(name_priority_class "$2")" \
        --argjson workers "$(cat "$release/installer/helm/journal/workers.json")" \
        -L "$release/installer" -f "$release/installer/cluster-values.jq" > "$INSTALL_WORK/values.json"
    echo "$INSTALL_WORK/values.json"
}

# The room of the node with the most of it, and no room when the cluster does not answer: <release> <namespace>
read_cluster_room() {
    kubectl --request-timeout=30s get nodes,pods --all-namespaces -o json 2> /dev/null |
        HOME=/dev/null jq -c --arg namespace "$2" -f "$1/installer/cluster-room.jq" 2> /dev/null | grep . ||
        HOME=/dev/null jq -nc '{cpu: 0, memory: 0, total: 0, nodes: 0}'
}

# The name of the priority the journal's pods get, so the cluster stops others first when memory runs out; nothing when
# this account may not make one, as it belongs to the whole cluster: <namespace>
name_priority_class() {
    ! kubectl --request-timeout=15s auth can-i create priorityclasses.scheduling.k8s.io > /dev/null 2>&1 ||
        printf 'journal-%s' "$1"
}

# Keeps the release and the settings of a cluster install in a folder of this machine, from which update.sh and the updater
# go on; what could not be kept is said in the last lines.
keep_cluster_installation() {
    local install="$1" release folder
    release=$(read_value "$install" release)
    folder=$(print_cluster_folder)
    if [ ! -e "$folder" ]; then
        move_release "$release" "$folder"
    elif [ "$(read_setting JOURNAL_PLACE "$folder")" = cluster ]; then
        replace_release_files "$release" "$folder"
    else
        keep_warning "$(print_text install.cluster_folder_taken folder "$folder")"
        return 0
    fi
    (cd "$folder" && write_cluster_settings "$folder" "$install" &&
        write_installed_commit "$(read_value "$install" commit)" &&
        install_cluster_updater "$folder" "$(read_value "$install" context)") ||
        keep_warning "$(print_text install.no_updater folder "$folder")"
    (cd "$folder" && make_agent_images > /dev/null 2>&1) || fail "$(print_text install.cluster_agent_images_failed)"
    (cd "$folder" && build_agent_images > /dev/null 2>&1) || :
    mkdir -p "$folder/storage/installation/reports"
    write_status "$folder/storage/installation/reports" "$(read_value "$install" commit)" \
        "$(read_value "$install" commit)" no updated "" "" "" "$(date +%s)" "" yes
}

print_cluster_folder() {
    absolute_folder "${JOURNAL_FOLDER:-$HOME/agent-journal-cluster}"
}

# The settings an update needs to put its release in the same cluster, in the same way: <folder> <values>
write_cluster_settings() {
    local install="$2" given
    [ -f .env ] || : > .env
    chmod 600 .env
    set_setting JOURNAL_PLACE cluster
    set_setting COMPOSE_PROJECT_NAME "$(name_installation "$1")"
    set_setting JOURNAL_REPOSITORY "$(read_value "$install" repository)"
    set_setting JOURNAL_BRANCH "$(read_value "$install" branch)"
    set_setting JOURNAL_CLUSTER "$(read_value "$install" context)"
    set_setting JOURNAL_NAMESPACE "$(read_value "$install" namespace)"
    set_setting JOURNAL_ADDRESS "$(read_value "$install" address)"
    print_given_settings | while IFS= read -r given; do
        set_setting "${given%%=*}" "${given#*=}"
    done
}

# The settings a cluster install takes as they were given, one to a line with its value, which is empty when it was not.
print_given_settings() {
    cat << SETTINGS
JOURNAL_NAME=${JOURNAL_NAME:-}
JOURNAL_DOMAIN=${JOURNAL_DOMAIN:-}
JOURNAL_NODE_PORT=${JOURNAL_NODE_PORT:-}
JOURNAL_IMAGE_REGISTRY=${JOURNAL_IMAGE_REGISTRY:-}
JOURNAL_APPARMOR=${JOURNAL_APPARMOR:-}
JOURNAL_TLS_SECRET=${JOURNAL_TLS_SECRET:-}
JOURNAL_AGENTS_MAX_CPU=${JOURNAL_AGENTS_MAX_CPU:-}
JOURNAL_AGENTS_MAX_MEMORY=${JOURNAL_AGENTS_MAX_MEMORY:-}
SETTINGS
}

# The names of those settings, for the update that reads them back.
list_cluster_settings() {
    print_given_settings | cut -d= -f1
}

# The updater runs without anyone to type a password, which the k3s of this machine asks of who is no administrator.
install_cluster_updater() {
    ! needs_k3s_rights "$2" || is_admin_without_password || return 1
    install_updater "$1"
}
