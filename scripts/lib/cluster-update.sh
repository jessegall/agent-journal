#!/bin/sh
# Updates a journal that runs in a Kubernetes cluster. Sourced by update.sh, whose lock, download, waiting and texts it uses,
# with installer/lib/cluster.sh and cluster-steps.sh of the release that does the update.

# Builds the downloaded release, gives the cluster its images and puts it in place of the one that runs, once no work runs
# and the database is backed up.
run_cluster_update() {
    local folder=$1 work=$2 lock=$3 installed=$4 release commit values key
    local INSTALL_WORK=$2
    release=$work/candidate
    commit=$(cat "$work/target")
    prepare_cluster_access "$folder" "$work"
    stop_if_disk_holds_pods "$namespace" "$work"
    # What cannot be put back stops nothing here: the new release has those tables too.
    put_back_failed_release "$namespace" "$release" || :
    allow_projects_docker "$release"
    carry_extensions "$release" || fail "$(print_text update.image_not_built)"
    ! database_answers "$namespace" || stop_if_work_unknown
    make_build_space "$work"
    ! needs_k3s_rights "$context" || clear_unused_k3s_images "$registry" "$commit"
    stop_without_disk_room "$context" "$work"
    mark_phase "$lock" "build $commit"
    print_text update.building
    key=$(read_github_key) || key=
    run_in_disk_room "$context" build_cluster_images "$release" "$registry" "$commit" "$context" "$key" ||
        fail "$(print_unbuilt update.no_space update.image_not_built)"
    local checked=0
    check_cluster_programs "$release" "$registry" "$commit" "$context" || checked=$?
    [ "$checked" -ne 1 ] ||
        abort_cluster_update "$(print_text update.program_other_sources program "$OTHER_PROGRAM")" \
            "$commit" "$registry" "$context"
    [ "$checked" -eq 0 ] ||
        abort_cluster_update "$(print_text update.programs_not_checked)" "$commit" "$registry" "$context"
    # The names are words of their own.
    # shellcheck disable=SC2046
    run_in_disk_room "$context" deliver_cluster_images "$context" $(list_cluster_images "$release" "$registry" "$commit") ||
        fail "$(print_unbuilt update.no_space install.cluster_images_unloaded)"
    { write_connection_keys "$namespace" "$work" && write_viewer_keys "$namespace" "$work"; } || fail "$(print_text install.cluster_refused namespace "$namespace")"
    values=$(prepare_cluster_values "$release" "$namespace" "$registry" "$commit" "$address")
    keep_cluster_service_images "$release" "$namespace" "$values" "$work/service-images"
    # Without its database the journal runs no work and cannot say so.
    if database_answers "$namespace"; then
        mark_waiting_for_agents "$lock"
        ensure_idle "${JOURNAL_UPDATE_WORK_WAIT:-1800}" || stop_for_work "$?"
    else
        repair_cluster_database "$release" "$namespace" "$values"
    fi
    keep_plugin_releases "$release" || fail "$(print_text update.releases_not_kept)"
    local held=0
    hold_for_migrations "$release" "$work" "$namespace" "$registry/app:$(print_app_tag "$release" "$commit")" "$values" || held=$?
    [ "$held" -ne 2 ] ||
        abort_cluster_update "$(print_text update.agent_images_failed problems "$CLUSTER_PROBLEMS")" \
            "$commit" "$registry" "$context"
    [ "$held" -eq 0 ] || fail "$(print_text update.not_stopped)"
    mark_phase "$lock" "backup $commit"
    if ! back_up_cluster_database "$namespace" "$folder/backups" "$installed"; then
        open_requests "$release" || :
        abort_cluster_update "$(print_text update.backup_failed)" "$commit" "$registry" "$context"
    fi
    mark_phase "$lock" "start $commit"
    print_text update.restarting
    start_cluster_candidate "$release" "$namespace" "$values" "$work" ||
        abort_cluster_update "$(print_text update.cluster_not_started)" "$commit" "$registry" "$context" "$work"
    print_text update.making_agent_images
    make_cluster_agent_images "$namespace" || {
        ! rollback_cluster_candidate "$namespace" "$work" || rm -f "$work/cluster-old-revision"
        abort_cluster_update "$(print_text update.agent_images_failed problems "$CLUSTER_PROBLEMS")" \
            "$commit" "$registry" "$context" "$work"
    }
    printf '%s\n' "$installed" > "$work/cluster-old-commit"
    swap_in_candidate "$work"
    write_installed_commit "$commit" || fail "$(print_text update.cluster_not_started)"
    finish_cluster_release "$work" "$commit"
    print_text update.updated tip "$commit"
}

# Has the candidate make its agent images while the release before still answers; what it wrote is in CLUSTER_PROBLEMS
# when it cannot: make_cluster_agent_images <namespace>
make_cluster_agent_images() {
    local output
    output=$(kubectl -n "$1" exec deployment/app -c app -- php artisan agent-images:ready 2>&1) && return 0
    CLUSTER_PROBLEMS=$(printf '%s' "$output" | tr '\n' ' ')
    return 1
}

# Ends the update before anything changes when a pod of the journal waits for room on a disk:
#   stop_if_disk_holds_pods <namespace> <work folder>
stop_if_disk_holds_pods() {
    local pod
    pod=$(list_pods_without_disk "$1" | sed -n '1s/ .*//p')
    [ -n "$pod" ] || return 0
    clear_work "$2"
    fail "$(print_text update.disk_full pod "$pod")"
}

# Ends the update before anything is built when the disk of this machine's k3s would not keep its share free:
#   stop_without_disk_room <context> <work folder>
stop_without_disk_room() {
    local refusal
    ! needs_k3s_rights "$1" || has_k3s_room "$BUILD_SPACE_NEEDED" || {
        refusal=$(print_disk_refusal update.no_space)
        clear_work "$2"
        fail "$refusal"
    }
}

# Puts the installed extensions in the downloaded release, so its app is built with them: carry_extensions <release>
carry_extensions() {
    [ -f extensions/installed.json ] || return 0
    mkdir -p "$1/extensions" && cp -R extensions/. "$1/extensions/" && chmod -R a+rX "$1/extensions"
}

# Ends the update before anything is built when the journal cannot say which work runs.
stop_if_work_unknown() {
    local answer status=0
    ! is_without_asking || return 0
    answer=$(wait_for_idle_journal 0) || status=$?
    [ "$status" -eq 2 ] || return 0
    print_text update.pods_unknown answer "$answer" >&2
    print_text update.without_asking >&2
    exit 1
}

# Holds requests from before the dump on when the installed release cannot go on with the new tables, and notes the
# migrations that run while they are held, which alone a dump may undo:
#   hold_for_migrations <new release> <work folder> <namespace> <image of the new release> <file with the chart's values>
hold_for_migrations() {
    rm -f .update/held-migrations
    list_new_migrations "$1" > /dev/null || return 0
    ! can_migrate_beside "$3" "$4" "$5" || return 0
    # No page may wait for an image, so they are made before requests are held.
    make_images_before_hold "$3" "$4" "$5" || return 2
    list_new_migrations "$1" > .update/held-migrations || return 1
    touch "$2/held"
    run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan down > /dev/null
}

# Has the new release make its agent images in a pod of its own while the release before answers. Images that need tables
# the migrations have not made yet are left to the candidate; what else it says is in CLUSTER_PROBLEMS when it fails:
#   make_images_before_hold <namespace> <image of the new release> <file with the chart's values>
make_images_before_hold() {
    local namespace=$1 pod=journal-agent-images answer=
    print_text update.making_agent_images
    remove_images_pod "$namespace"
    print_images_pod "$pod" "$2" "$3" | kubectl --request-timeout=15s -n "$namespace" apply -f - > /dev/null 2>&1 &&
        kubectl -n "$namespace" wait "pod/$pod" --for=jsonpath='{.status.phase}'=Succeeded --timeout=1900s > /dev/null 2>&1
    answer=$(kubectl --request-timeout=15s -n "$namespace" logs "$pod" 2> /dev/null) || answer=
    remove_images_pod "$namespace"
    case $answer in *agent-images-exit=0*|*agent-images-exit=3*) return 0 ;; esac
    CLUSTER_PROBLEMS=$(printf '%s' "$answer" | tr '\n' ' ')
    return 1
}

# Takes away the pod that made images and the rule that let it fetch: remove_images_pod <namespace>
remove_images_pod() {
    kubectl --request-timeout=15s -n "$1" delete pod/journal-agent-images networkpolicy/journal-agent-images \
        --ignore-not-found > /dev/null 2>&1 || :
}

# The start of what a pod runs: a cluster opens the network of a new pod a moment after it starts, and refuses it until
# then. It goes on once the database takes a connection, and after half a minute without one: print_network_wait
print_network_wait() {
    printf '%s ' 'tries=0; until [ "$tries" -ge 60 ] ||' \
        "php -r 'exit(@fsockopen(getenv(\"DB_HOST\"), (int) getenv(\"DB_PORT\"), \$code, \$text, 2) ? 0 : 1);'; do" \
        'tries=$((tries + 1)); sleep 0.5; done;'
}

# That pod, on the node of the journal with its agents' daemon, with the settings of the app and no label a Service sends
# requests to, and the rule that lets it fetch over public HTTPS: print_images_pod <name> <image> <file with the values>
print_images_pod() {
    local policy=IfNotPresent
    # An image with no registry named was loaded into the node, and whoever holds its name elsewhere is never asked.
    case $2 in docker.io/journal/*) policy=Never ;; esac
    HOME=/dev/null jq --arg name "$1" --arg image "$2" --arg policy "$policy" --arg wait "$(print_network_wait)" '
        {"10.0.0.0/8": 1, "172.16.0.0/12": 1, "192.168.0.0/16": 1, "169.254.0.0/16": 1, "100.64.0.0/10": 1,
            "127.0.0.0/8": 1} as $private
        | (($private | keys) + (.network.blockedRanges // [])) as $closed
        | {apiVersion: "v1", kind: "List", items: [
            {apiVersion: "networking.k8s.io/v1", kind: "NetworkPolicy", metadata: {name: $name},
                spec: {podSelector: {matchLabels: {"journal-images": "making"}}, policyTypes: ["Egress"],
                    egress: [{to: [{ipBlock: {cidr: "0.0.0.0/0", except: $closed}}],
                        ports: [{protocol: "TCP", port: 443}]}]}},
            {apiVersion: "v1", kind: "Pod",
                metadata: {name: $name, labels: {"journal-role": "app", "journal-images": "making"}},
                spec: ({restartPolicy: "Never", automountServiceAccountToken: false, enableServiceLinks: false,
                    affinity: {podAffinity: {requiredDuringSchedulingIgnoredDuringExecution: [
                        {topologyKey: "kubernetes.io/hostname",
                            labelSelector: {matchLabels: {"journal-role": "journal"}}}]}},
                    volumes: [{name: "installation-data", persistentVolumeClaim: {claimName: "installation-data-journal-0"}},
                        {name: "work-data", persistentVolumeClaim: {claimName: "work-data-journal-0"}}],
                    containers: [{name: "journal", image: $image, imagePullPolicy: $policy,
                        command: ["sh", "-c", ($wait + "php artisan agent-images:ready; echo agent-images-exit=$?")],
                        envFrom: [{configMapRef: {name: "journal-environment"}}, {secretRef: {name: "journal-app"}},
                            {secretRef: {name: "journal-runtime"}}],
                        env: [{name: "REDIS_PASSWORD",
                            valueFrom: {secretKeyRef: {name: "journal-redis", key: "REDIS_PASSWORD"}}}],
                        volumeMounts: [
                            {name: "installation-data", subPath: "sockets/agent-docker", mountPath: "/run/agent-docker"},
                            {name: "work-data", subPath: "uploads", mountPath: "/srv/journal/uploads"}]}]}
                    + (if (.pullSecret // "") == "" then {} else {imagePullSecrets: [{name: .pullSecret}]} end)
                    + (if (.appArmor // "") == "" then {}
                        else {securityContext: {appArmorProfile: {type: .appArmor}}} end))}]}' "$3"
}

# Asks the new release, in a pod of its own, whether the installed one can go on beside its migrations. No answer is no:
#   can_migrate_beside <namespace> <image of the new release> <file with the chart's values>
can_migrate_beside() {
    run_as_migrator "$1" journal-migration-check "$2" "$3" 180 \
        'php artisan journal:migrations-can-roll > /dev/null 2>&1 && echo beside || echo held' | grep -qx beside
}

# Runs shell code of the journal in a pod of its own with the sign-in of the migrations, and gives what it printed. The
# code always ends well, as nothing waits for a pod that failed:
#   run_as_migrator <namespace> <name of the pod> <image> <file with the chart's values> <seconds> <code>
run_as_migrator() {
    local namespace=$1 pod=$2 answer=
    kubectl --request-timeout=15s -n "$namespace" delete pod "$pod" --ignore-not-found > /dev/null 2>&1 || :
    print_migrator_pod "$pod" "$3" "$4" "$6" |
        kubectl --request-timeout=15s -n "$namespace" apply -f - > /dev/null 2>&1 || return 1
    kubectl -n "$namespace" wait "pod/$pod" --for=jsonpath='{.status.phase}'=Succeeded --timeout="${5}s" > /dev/null 2>&1 || :
    answer=$(kubectl --request-timeout=15s -n "$namespace" logs "$pod" 2> /dev/null) || answer=
    kubectl --request-timeout=15s -n "$namespace" delete pod "$pod" --wait=false > /dev/null 2>&1 || :
    printf '%s\n' "$answer"
}

# That pod, with every extension off, as none of their code gets that sign-in, and with the labels and the settings of the migration job, so it reaches the database:
#   print_migrator_pod <name> <image> <file with the chart's values> <code>
print_migrator_pod() {
    local policy=IfNotPresent
    # An image with no registry named was loaded into the node, and whoever holds its name elsewhere is never asked.
    case $2 in docker.io/journal/*) policy=Never ;; esac
    HOME=/dev/null jq --arg name "$1" --arg image "$2" --arg policy "$policy" \
        --arg code "$(print_network_wait)$4" '
        def secret($variable; $secret; $key): {name: $variable, valueFrom: {secretKeyRef: {name: $secret, key: $key}}};
        {apiVersion: "v1", kind: "Pod", metadata: {name: $name, labels: {"journal-role": "migrate"}},
            spec: ({restartPolicy: "Never", automountServiceAccountToken: false, enableServiceLinks: false,
                containers: [{name: "journal", image: $image, imagePullPolicy: $policy, command: ["sh", "-c", $code],
                    envFrom: [{configMapRef: {name: "journal-environment"}}, {secretRef: {name: "journal-app"}},
                        {secretRef: {name: "journal-runtime"}}],
                    env: [{name: "JOURNAL_EXTENSIONS_OFF", value: "all"}, secret("REDIS_PASSWORD"; "journal-redis"; "REDIS_PASSWORD"),
                        secret("DB_USERNAME"; "journal-migrator"; "DB_USERNAME"),
                        secret("DB_PASSWORD"; "journal-migrator"; "DB_PASSWORD")]}]}
                + (if (.pullSecret // "") == "" then {} else {imagePullSecrets: [{name: .pullSecret}]} end)
                + (if (.appArmor // "") == "" then {}
                    else {securityContext: {appArmorProfile: {type: .appArmor}}} end))}' "$3"
}

# The migrations of a release that the installed one has not, by name; it fails when there are none.
list_new_migrations() {
    list_migrations "$1" | grep -vxF -- "$(list_migrations .)"
}

list_migrations() {
    (cd "$1" 2> /dev/null && find app database domain -path '*/migrations/*.php' ! -path '*/tests/*' 2> /dev/null) |
        sed -e 's#.*/##' -e 's#\.php$##'
}

# Puts the database back as the installed release left it when a later one changed its tables and then did not start,
# and only when the requests were held for each of those changes. Otherwise work may have been saved since the dump, so
# the database stays and the dump is named: put_back_database <namespace> <later release>
put_back_database() {
    local applied dump
    applied=$(list_later_tables "$1" "$2") || return 0
    # shellcheck disable=SC2012
    dump=$(ls -1t backups/*-"$(read_installed_commit)".sql backups/*-"$(read_installed_commit)".sql.gz 2> /dev/null | head -n 1)
    if ! were_held "$applied"; then
        print_text update.database_kept file "${dump:-backups}" >&2
        return 0
    fi
    if [ -n "$dump" ] && restore_cluster_dump "$1" "$dump"; then
        print_text update.database_back
        start_cluster_connections_anew "$1"
    else
        print_text update.database_not_back file "${dump:-backups}" >&2
        return 1
    fi
}

# Whether each of these migrations ran while requests were held. A note that is missing says so of none:
#   were_held <names of migrations>
were_held() {
    ! printf '%s\n' "$1" | grep -qvxF -- "$(cat .update/held-migrations 2> /dev/null)"
}

# The connection service holds what PHP told it last and takes nothing older, so it starts anew beside a database that
# was put back: start_cluster_connections_anew <namespace>
start_cluster_connections_anew() {
    kubectl -n "$1" rollout restart deployment/connections > /dev/null 2>&1 || :
}

# Whether a migration of the later release ran already: has_later_tables <namespace> <later release>
has_later_tables() {
    list_later_tables "$1" "$2" > /dev/null
}

# The migrations of the later release that ran already, by name; it fails when none did:
#   list_later_tables <namespace> <later release>
list_later_tables() {
    local new applied
    new=$(list_new_migrations "$2") || return 1
    applied=$(ask_cluster_database "$1" -Atc 'select migration from migrations' < /dev/null) || return 1
    printf '%s\n' "$applied" | grep -xF -- "$new"
}

# Everything in the database gives way to what the dump holds, in one transaction: one that cannot be read changes nothing.
restore_cluster_dump() {
    case $2 in *.gz) gzip -t -- "$2" || return 1 ;; esac
    {
        print_empty_schema
        print_dump "$2"
        print_link_clearing
    } | ask_cluster_database "$1" -q -1 > /dev/null
}

# The schema as a new database has it, which is what a dump expects to find.
print_empty_schema() {
    cat << 'SQL'
SET lock_timeout = '60s';
SET client_min_messages = warning;
DROP SCHEMA IF EXISTS artifact_viewer CASCADE;
DROP SCHEMA IF EXISTS guest_chat CASCADE;
DROP SCHEMA public CASCADE;
CREATE SCHEMA public AUTHORIZATION pg_database_owner;
GRANT USAGE ON SCHEMA public TO PUBLIC;
SQL
}

# Lets requests in again after an update that held them for its new tables: open_requests <release that was tried>
open_requests() {
    list_new_migrations "$1" > /dev/null || return 0
    run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan up > /dev/null
}

# Runs psql in the database of the journal, with what comes in as its script: ask_cluster_database <namespace> <options…>
ask_cluster_database() {
    local space=$1
    shift
    kubectl -n "$space" exec -i postgres-0 -- psql -X -v ON_ERROR_STOP=1 -U postgres -d journal "$@"
}

# Keeps the front door and Reverb images when their inputs match the installed release.
keep_cluster_service_images() {
    local images web= reverb= keep
    images=$(kubectl -n "$2" get deployments web reverb -o json 2>/dev/null) || return 0
    keep=$(printf '%s\n' "$images" | HOME=/dev/null jq -c '[.items[] | .metadata.name as $name
        | .spec.template.spec.containers[] | select(.name == $name) | {key: $name, value: .image}] | from_entries') || return 0
    [ -n "$keep" ] || return 0
    printf '%s\n' "$keep" > "$4"

    if cluster_files_match "$1" .docker/web/Dockerfile .docker/web/Caddyfile .docker/web/ArtifactViewCaddyfile \
        .docker/web/GuestChatCaddyfile .docker/web/artifact-view.html \
        .docker/web/artifact-view-trial.html .docker/web/guest-chat.html \
        installer/helm/journal/files/Caddyfile && cluster_door_has_pages "$1" "$2"; then
        web=$(printf '%s\n' "$keep" | HOME=/dev/null jq -r '.web // empty')
    fi
    if cluster_files_match "$1" .docker/app/Dockerfile composer.lock config/reverb.php routes/channels.php; then
        reverb=$(printf '%s\n' "$keep" | HOME=/dev/null jq -r '.reverb // empty')
    fi
    HOME=/dev/null jq --arg web "$web" --arg reverb "$reverb" '
        (if $web == "" then . else .images.web = $web end)
        | (if $reverb == "" then . else .images.reverb = $reverb end)' "$3" > "$3.new" && mv -f "$3.new" "$3"
}

# Whether the front door that runs has every page the release puts in its image, whatever the release before it holds:
#   cluster_door_has_pages <release folder> <namespace>
cluster_door_has_pages() {
    local tests
    [ -f "$1/.docker/web/Dockerfile" ] || return 0
    tests=$(print_page_tests "$1")
    # The options and paths of test are words of their own.
    # shellcheck disable=SC2086
    [ -z "$tests" ] || kubectl -n "$2" exec deployment/web -c web -- test $tests < /dev/null
}

# Compares the files that a cluster service uses across two releases.
cluster_files_match() {
    local release=$1 before after
    shift
    before=$(mark_files . "$@") || return 1
    after=$(mark_files "$release" "$@") || return 1
    [ "$before" = "$after" ]
}

# Checks the configured cluster and makes its command-line tools available for this update.
prepare_cluster_access() {
    connect_to_cluster "$1" "$2" || fail "$(print_text update.cluster_silent context "$context")"
    builds_without_docker "$context" || require_docker
    PATH=$(add_tools "$(provide_jq "$2")")
    provide_cluster_helm "$2"
}

# Runs an update step with the cluster settings of this installation.
with_cluster_settings() {
    local name context namespace address registry
    for name in $(list_cluster_settings); do
        export "$name=$(read_setting "$name")"
    done
    context=$(read_setting JOURNAL_CLUSTER)
    namespace=$(read_setting JOURNAL_NAMESPACE)
    address=$(read_setting JOURNAL_ADDRESS)
    registry=${JOURNAL_IMAGE_REGISTRY:-docker.io/journal}
    "$@"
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

# A packed dump of the database as the old release left it, kept in the backups folder and named in BACKUP_FILE; fails when
# none could be made:
#   back_up_cluster_database <namespace> <folder> <commit of the old release>
back_up_cluster_database() {
    local file
    file=$2/$(date +%Y%m%d-%H%M%S)-$3.sql
    mkdir -p "$2" || return 1
    print_text update.backing_up file "$file"
    # The options are words of their own.
    # shellcheck disable=SC2086
    kubectl -n "$1" exec postgres-0 -- pg_dump -U postgres -d journal $DUMP_WITHOUT_LINKS > "$file" || {
        rm -f -- "$file"
        return 1
    }
    pack_dump "$file" || return 1
    [ ! -f "$file.gz" ] || file=$file.gz
    BACKUP_FILE=$file
}

# Starts and checks the candidate while the runtime pod still answers. A failed candidate leaves the old release in place.
start_cluster_candidate() {
    local space=$2 before
    before=$(read_chart_revision "$space") || return 1
    printf '%s\n' "$before" > "$4/cluster-old-revision" || return 1
    if install_stage_beside "$1/installer/helm/journal" "$space" "$3" beside && report_cluster_update_mode "$space"; then
        return 0
    fi
    print_cluster_state "$space"
    ! rollback_cluster_candidate "$space" "$4" || rm -f "$4/cluster-old-revision"
    return 1
}

# Reports the maintenance state only after the candidate has become ready.
report_cluster_update_mode() {
    local mode
    mode=$(cluster_maintenance "$1") || return 1
    case $mode in
        true) print_text update.holding ;;
        false) print_text update.rolling ;;
        *) return 1 ;;
    esac
    print_text update.app_ready
}

# Gives the maintenance state shared by the app pods.
cluster_maintenance() {
    local status
    status=$(run_limited "$APP_ANSWER_SECONDS" kubectl -n "$1" exec deployment/app -c app -- php artisan about --only=environment --json) ||
        return 1
    printf '%s\n' "$status" | HOME=/dev/null jq -r '.environment.maintenance_mode'
}

# Has the ready release take over, and takes away what the old one leaves: finish_cluster_release <work> <commit>
finish_cluster_release() {
    local values=$1/values.json old service_memory_failed=
    switch_cluster_release "$1" "$(print_app_tag . "$2")"
    check_cluster_service_memory "$1" "$namespace" || service_memory_failed=yes
    old=$(cat "$1/cluster-old-commit")
    [ "$old" = "$2" ] || remove_cluster_images "$old" "$registry" "$context" "$values" "$1/service-images"
    clear_old_dumps backups
    clear_work "$1"
    [ -z "$service_memory_failed" ] || fail "$(print_text update.service_memory_limit)"
}

# Switches the Service to the ready release before replacing the runtime pod that used to answer it:
#   switch_cluster_release <work> <release label of its pods>
switch_cluster_release() {
    local chart=installer/helm/journal values=$1/values.json
    install_chart_stage "$chart" "$namespace" "$values" update --set holdRuntime=true ||
        fail "$(print_text update.cluster_not_started)"
    wait_for_cluster_route "$namespace" "$2" || fail "$(print_text update.cluster_not_started)"
    hand_over_cluster_requests "$namespace" "$2" || fail "$(print_text update.cluster_not_started)"
    install_chart_stage "$chart" "$namespace" "$values" update || fail "$(print_text update.cluster_not_started)"
    kubectl -n "$namespace" rollout status statefulset/journal --timeout=20m >/dev/null ||
        fail "$(print_text update.cluster_not_started)"
    run_limited "$APP_ANSWER_SECONDS" kubectl -n "$namespace" exec deployment/app -c app -- php artisan up >/dev/null ||
        fail "$(print_text update.cluster_not_started)"
    build_agent_images
}

# Returns held requests through the Service before stopping the old runtime.
hand_over_cluster_requests() {
    local mode release
    mode=$(cluster_maintenance "$1") || return 1
    case $mode in
        false) return 0 ;;
        true) ;;
        *) return 1 ;;
    esac
    release=$(kubectl -n "$1" get pod journal-0 --ignore-not-found -o 'jsonpath={.metadata.labels.journal-release}') ||
        return 1
    [ "$release" = "$2" ] || run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan journal:hand-over >/dev/null
}

# Waits until the app Service lists the ready candidate before replacing or releasing the old runtime.
wait_for_cluster_route() {
    local candidate
    candidate=$(kubectl -n "$1" get pods -l "journal-role=app,journal-release=$2" \
        -o 'jsonpath={.items[0].metadata.name}') || return 1
    [ -n "$candidate" ] || return 1
    kubectl -n "$1" wait --timeout=60s --for="jsonpath={.endpoints[*].targetRef.name}=$candidate" \
        endpointslices -l kubernetes.io/service-name=app
}

# Completes an interrupted handover or puts back a candidate that had never taken traffic.
recover_cluster_candidate() {
    if [ -s "$1/cluster-old-revision" ]; then
        with_cluster_settings resume_cluster_candidate "$@"
    elif [ -f "$1/held" ]; then
        with_cluster_settings reopen_cluster_journal "$1"
    fi
}

# Lets requests in again after an update that was cut off before it changed anything.
reopen_cluster_journal() {
    prepare_cluster_access . "$1"
    run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan up > /dev/null
}

# Uses the recorded target to resume the cutover or restore the chart that was serving.
resume_cluster_candidate() {
    local work=$1 target
    prepare_cluster_access . "$work"
    target=$(cat "$work/target")
    if [ "$target" = "$2" ]; then
        finish_cluster_release "$work" "$target"
    else
        rollback_cluster_candidate "$namespace" "$work" || return 1
        [ ! -d "$work/previous" ] || restore_previous "$work"
    fi
}

# Restores the chart revision that served before any traffic switched.
rollback_cluster_candidate() {
    local before
    before=$(cat "$2/cluster-old-revision") || return 1
    restore_chart_revision "$1" "$before" "$2/candidate"
}

# Puts back the release that ran last when a later one never started: the pods of that one keep the memory the next needs,
# and nobody reaches the journal meanwhile. When its pods are back already, only the database may still have the tables of
# the later one: put_back_failed_release <namespace> <release that is installed now>
put_back_failed_release() {
    local before
    before=$(helm history journal --namespace "$1" -o json 2> /dev/null |
        HOME=/dev/null jq -r 'if (.[-1].status // "deployed") == "deployed" then empty
            else [.[] | select(.status == "deployed") | .revision] | last // empty end' 2> /dev/null) || return 0
    if [ -n "$before" ]; then
        print_text update.putting_back
        restore_chart_revision "$1" "$before" "$2"
    elif database_answers "$1" && has_later_tables "$1" "$2"; then
        print_text update.putting_back
        put_back_database "$1" "$2" && open_requests "$2"
    fi
}

# Gives the cluster an earlier revision of the chart again with the database that belongs to it, and waits until its pods
# run: restore_chart_revision <namespace> <revision> <release that was tried>
restore_chart_revision() {
    clear_stopped_stage "$1"
    clear_unready_data_pods "$1" || return 1
    clear_left_out_resources "$1" "$2"
    if ! helm rollback journal "$2" --namespace "$1" --timeout 20m ||
        ! kubectl -n "$1" rollout status statefulset/postgres --timeout=10m > /dev/null ||
        ! put_back_database "$1" "$3" ||
        ! wait_for_release_pods "$1"; then
        print_text update.services_not_restarted >&2
        return 1
    fi
    open_requests "$3"
}

# Takes away what the revision has, the release that failed leaves out, and the cluster still holds: helm goes back to no
# revision while such a one is there, and makes it again itself. What keeps data stays:
#   clear_left_out_resources <namespace> <revision to go back to>
clear_left_out_resources() {
    local tried resource
    tried=$(helm get manifest journal --namespace "$1" 2> /dev/null | list_manifest_resources "$1") || return 0
    [ -n "$tried" ] || return 0
    helm get manifest journal --revision "$2" --namespace "$1" 2> /dev/null | list_manifest_resources "$1" |
        while IFS= read -r resource; do
            case $resource in persistentvolumeclaim/* | statefulset* | secret/* | namespace/*) continue ;; esac
            ! printf '%s\n' "$tried" | grep -qxF "$resource" || continue
            kubectl -n "$1" delete "$resource" --ignore-not-found < /dev/null > /dev/null || :
        done
}

# The resources of a manifest read from standard input by type and name, one a line: list_manifest_resources <namespace>
list_manifest_resources() {
    kubectl -n "$1" create --dry-run=client --output name --filename - 2> /dev/null
}

# Waits until what answers a user runs again.
wait_for_release_pods() {
    kubectl -n "$1" rollout status deployment/app --timeout=20m > /dev/null &&
        kubectl -n "$1" rollout status deployment/web --timeout=10m > /dev/null &&
        kubectl -n "$1" rollout status statefulset/journal --timeout=20m > /dev/null
}

# Gives the Helm revision currently installed in this namespace.
read_chart_revision() {
    local status
    status=$(helm status journal --namespace "$1" -o json) || return 1
    printf '%s\n' "$status" | HOME=/dev/null jq -er '.version | numbers'
}

# What the pods say of themselves, for the update's log, before they go.
print_cluster_state() {
    kubectl --request-timeout=15s -n "$1" get pods >&2 || :
    kubectl --request-timeout=15s -n "$1" logs -l journal-role=migrate --tail=50 >&2 || :
}

# Ends the update with the reason. The images of the release it brought go again, but for those k3s alone holds, which
# the next try of that commit uses:
#   abort_cluster_update <reason> <commit> <registry> <context> [work]
abort_cluster_update() {
    print_text update.failed reason "$1" >&2
    [ ! -s "${5:-}/cluster-old-revision" ] || exit 1
    print_text update.old_release_back commit "$(read_installed_commit)" >&2
    [ "$2" = "$(read_installed_commit)" ] || builds_without_docker "$4" || remove_cluster_images "$2" "$3" "$4"
    clear_old_dumps backups
    exit 1
}

# Takes the images of a release that no longer runs, or never did, off this machine and out of its k3s:
#   remove_cluster_images <commit> <registry> <context>
remove_cluster_images() {
    local tag names previous=${5:-}
    names=$(list_cluster_images . "$2" "$1")
    for tag in $names; do
        keep_cluster_image "$tag" "${4:-}" || remove_cluster_image "$tag" "$3"
    done
    if [ -s "$previous" ]; then
        for tag in $(HOME=/dev/null jq -r '.[]' "$previous"); do
            case $tag in
                "$2/app:"*|"$2/web:"*) ;;
                *) continue ;;
            esac
            printf '%s\n' "$names" | grep -qxF -- "$tag" || keep_cluster_image "$tag" "${4:-}" || remove_cluster_image "$tag" "$3"
        done
    fi
    docker builder prune -af --filter until=168h > /dev/null 2>&1 || :
}

# Whether a running service of the new release uses this image.
keep_cluster_image() {
    [ -n "$2" ] && HOME=/dev/null jq -e --arg tag "$1" '.images | any(. == $tag)' "$2" >/dev/null
}

# Removes an unused image name from the build engine and the local cluster.
remove_cluster_image() {
    local root=
    [ "$(id -u)" -eq 0 ] || root=sudo
    docker image rm "$1" > /dev/null 2>&1 || :
    ! needs_k3s_rights "$2" || $root k3s ctr images rm "$1" > /dev/null 2>&1 || :
}
