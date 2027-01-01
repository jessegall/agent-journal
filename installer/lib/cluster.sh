# The installer's steps for a journal in a Kubernetes cluster: the cluster kubectl names now, a helm of the pinned
# version, the journal's keys as Secrets and the chart's stages one after the other.

# The context kubectl names now, when the cluster it names answers; nothing otherwise.
current_cluster() {
    local context
    command -v kubectl > /dev/null 2>&1 || return 1
    context=$(kubectl config current-context 2> /dev/null) || return 1
    [ -n "$context" ] || return 1
    kubectl --request-timeout=15s version > /dev/null 2>&1 || return 1
    echo "$context"
}

# The cluster kubectl uses now, for the installer to offer: one that answers and can get the journal's images. Never asks
# for a password; nothing when there is none.
find_cluster() {
    local context
    # What reads k3s's config sets it for this look only.
    (
        if is_admin_without_password; then
            use_k3s_config "$INSTALL_WORK"
        elif is_k3s_closed; then
            printf 'default\n'
            exit 0
        fi
        context=$(current_cluster) && can_get_images "$context" && printf '%s\n' "$context"
    )
}

# Whether this machine's own k3s is the only cluster here and shows its config to an administrator alone. k3s names its
# context default.
is_k3s_closed() {
    [ -z "${KUBECONFIG:-}" ] && [ ! -f "${HOME:-/root}/.kube/config" ] && [ -e /etc/rancher/k3s/k3s.yaml ] &&
        [ ! -r /etc/rancher/k3s/k3s.yaml ]
}

# Whether the cluster can get the images built here: from a registry named, or loaded into it on this machine.
can_get_images() {
    [ -z "${JOURNAL_IMAGE_REGISTRY:-}" ] || return 0
    case "$1" in
        kind-* | k3d-* | minikube) ;;
        *) command -v k3s > /dev/null 2>&1 ;;
    esac
}

# Whether the cluster is the k3s of this machine, which gives its config and takes images only as root.
needs_k3s_rights() {
    case "$1" in
        kind-* | k3d-* | minikube) return 1 ;;
        *) [ -z "${JOURNAL_IMAGE_REGISTRY:-}" ] && command -v k3s > /dev/null 2>&1 ;;
    esac
}

# Keeps the rights the user gave while the installer, a process number, runs: building outlasts a password's time.
keep_admin_rights() {
    while kill -0 "$1" 2> /dev/null && sudo -n -v 2> /dev/null; do
        sleep 30
    done
}

# The namespace the journal gets in the cluster.
cluster_namespace() {
    printf '%s\n' "${JOURNAL_NAMESPACE:-agent-journal}"
}

# On k3s with no other config, helm is pointed at a private copy of the config only k3s's own kubectl finds.
use_k3s_config() {
    local root=
    [ -z "${KUBECONFIG:-}" ] && [ ! -f "${HOME:-/root}/.kube/config" ] || return 0
    command -v k3s > /dev/null 2>&1 || return 0
    [ "$(id -u)" -eq 0 ] || root=sudo
    (umask 077 && $root k3s kubectl config view --raw > "$1/kubeconfig") || return 0
    export KUBECONFIG="$1/kubeconfig"
}

# The folder of a helm 3 for the install; nothing when the machine has one already, or no release file fits it.
provide_helm() {
    local asset sum
    ! helm_is_three || return 0
    asset=$(helm_asset) || return 0
    sum=$(helm_sum "$asset")
    mkdir -p "$1/helm"
    curl -fsSL --retry 3 --connect-timeout 15 "https://get.helm.sh/helm-v3.19.0-$asset.tar.gz" -o "$1/helm/helm.tar.gz" ||
        return 0
    [ "$(sha256_of "$1/helm/helm.tar.gz")" = "$sum" ] || return 0
    tar -xzf "$1/helm/helm.tar.gz" -C "$1/helm" "$asset/helm" || return 0
    mkdir -p "$1/bin"
    mv "$1/helm/$asset/helm" "$1/bin/helm"
    echo "$1/bin"
}

helm_is_three() {
    command -v helm > /dev/null 2>&1 && helm version --short 2> /dev/null | grep -q '^v3\.'
}

# The name of helm's release file for this system; none for a system it has no file for.
helm_asset() {
    local system machine
    case "$(uname -s)" in Linux) system=linux ;; Darwin) system=darwin ;; *) return 1 ;; esac
    case "$(uname -m)" in x86_64 | amd64) machine=amd64 ;; aarch64 | arm64) machine=arm64 ;; *) return 1 ;; esac
    echo "$system-$machine"
}

# The SHA-256 sum helm 3.19.0 publishes for the release file.
helm_sum() {
    case "$1" in
    linux-amd64) echo a7f81ce08007091b86d8bd696eb4d86b8d0f2e1b9f6c714be62f82f96a594496 ;;
    linux-arm64) echo 440cf7add0aee27ebc93fada965523c1dc2e0ab340d4348da2215737fc0d76ad ;;
    darwin-amd64) echo 09a108c0abda42e45af172be65c49125354bf7cd178dbe10435e94540e49c7b9 ;;
    darwin-arm64) echo 31513e1193da4eb4ae042eb5f98ef9aca7890cfa136f4707c8d4f70e2115bef6 ;;
    esac
}

# The journal's keys, each a Secret made once: an install that goes on keeps the keys its data was made with.
# Fails on the first one the cluster does not take.
write_cluster_keys() {
    local namespace=$1 folder=$2 redis_password signals_password
    redis_password=$(random_hex 16)
    signals_password=$(random_hex 24)
    write_cluster_key "$namespace" "$folder" journal-app \
        "APP_KEY=base64:$(random_base64 32)" "REVERB_APP_ID=$(random_hex 4)" "REVERB_APP_SECRET=$(random_hex 16)" \
        "JOURNAL_SETUP_CODE=$(random_hex 8)" &&
    write_cluster_key "$namespace" "$folder" journal-runtime "DB_USERNAME=journal" "DB_PASSWORD=$(random_hex 16)" &&
    write_cluster_key "$namespace" "$folder" journal-migrator "DB_USERNAME=journal_migrate" "DB_PASSWORD=$(random_hex 16)" &&
    write_cluster_key "$namespace" "$folder" journal-bootstrap "POSTGRES_PASSWORD=$(random_hex 16)" &&
    write_cluster_key "$namespace" "$folder" journal-redis "REDIS_PASSWORD=$redis_password" \
        "redis.conf=requirepass $redis_password" &&
    write_cluster_key "$namespace" "$folder" journal-signals "password=$signals_password" \
        "signals.conf=user journal on >$signals_password ~signals -@all +xread +xdel" &&
    write_cluster_key "$namespace" "$folder" journal-credentials "INTEGRATION_CREDENTIALS_KEY=$(random_base64 32)" &&
    write_connection_keys "$namespace" "$folder" &&
    write_viewer_keys "$namespace" "$folder"
}

# The two secrets by which PHP and the connection service know each other, also for a cluster installed before there was
# one: what is there already stays.
write_connection_keys() {
    write_cluster_key "$1" "$2" journal-connections "to-service=$(random_hex 32)" "to-journal=$(random_hex 32)"
}

# The password the viewer of shared artifacts logs in with, and the two certificates by which the front door and its
# pod know each other, each pod with its own key alone. What is there already stays.
write_viewer_keys() {
    write_cluster_key "$1" "$2" journal-viewer "password=$(random_hex 32)" || return 1
    write_cluster_key "$1" "$2" journal-guest "password=$(random_hex 32)" || return 1
    ! has_cluster_secret "$1" journal-viewer-door || ! has_cluster_secret "$1" journal-viewer-link || return 0
    command -v openssl > /dev/null 2>&1 || { print_text install.cluster_no_openssl >&2 && return 1; }
    make_viewer_certificates "$2" &&
        kubectl --request-timeout=15s -n "$1" delete secret --ignore-not-found journal-viewer-door journal-viewer-link \
            > /dev/null &&
        write_certificate_secret "$1" journal-viewer-door "$2" door.crt door.key link.crt &&
        write_certificate_secret "$1" journal-viewer-link "$2" link.crt link.key door.crt
    set -- "$2" "$?"
    rm -f -- "$1/door.key" "$1/link.key" "$1/door.crt" "$1/link.crt"
    return "$2"
}

has_cluster_secret() {
    kubectl --request-timeout=15s -n "$1" get secret "$2" > /dev/null 2>&1
}

# A certificate for each side, signed by itself, which the other side alone trusts: make_viewer_certificates <folder>
make_viewer_certificates() {
    local side name
    for side in door link; do
        name=artifact-viewer
        [ "$side" = door ] || name=artifact-viewer-link
        # The openssl of a Mac writes the curve out in full unless its name is asked for, and Go refuses that.
        openssl req -x509 -newkey ec -pkeyopt ec_paramgen_curve:prime256v1 -pkeyopt ec_param_enc:named_curve -nodes \
            -days 36500 -subj "/CN=$name" -addext "subjectAltName=DNS:$name" \
            -keyout "$1/$side.key" -out "$1/$side.crt" 2> /dev/null || return 1
    done
}

# One Secret from the files named: write_certificate_secret <namespace> <name> <folder> <file>...
write_certificate_secret() {
    local namespace=$1 name=$2 folder=$3 file
    shift 3
    for file in "$@"; do
        set -- "$@" "--from-file=$file=$folder/$file"
        shift
    done
    kubectl --request-timeout=15s -n "$namespace" create secret generic "$name" "$@" > /dev/null
}

# The code the first account is made with, as the journal's keys hold it; nothing for keys made before there was one.
read_cluster_setup_code() {
    kubectl --request-timeout=15s -n "$1" get secret journal-app -o go-template='{{with .data.JOURNAL_SETUP_CODE}}{{base64decode .}}{{end}}' \
        2> /dev/null || :
}

# One Secret from the values given, through a private file, so no value stands on a command line.
write_cluster_key() {
    local namespace=$1 folder=$2 name=$3 file
    shift 3
    kubectl --request-timeout=15s -n "$namespace" get secret "$name" > /dev/null 2>&1 && return 0
    file=$folder/$name.env
    printf '%s\n' "$@" > "$file"
    kubectl --request-timeout=15s -n "$namespace" create secret generic "$name" --from-env-file="$file" > /dev/null || {
        rm -f -- "$file"
        return 1
    }
    rm -f -- "$file"
}

# The AppArmor profile the journal's pods get: the one named, none where the node's own profile was seen to pass signals
# between the processes of one container, and Unconfined otherwise. Without those signals every Go program hangs.
find_pod_profile() {
    local namespace=$1 image=$2 seen
    if [ -n "${JOURNAL_APPARMOR:-}" ]; then
        echo "$JOURNAL_APPARMOR"
        return 0
    fi
    seen=$(read_signal_check "$namespace" "$image")
    [ "$seen" = passed ] || echo Unconfined
}

# Runs a pod in which one process ends another, and prints whether that passed or was refused; nothing when it never ran.
read_signal_check() {
    local namespace=$1 image=$2 pod=journal-signal-check policy=IfNotPresent
    # An image with no registry named was loaded into the node, and whoever holds its name elsewhere is never asked.
    case $image in docker.io/journal/*) policy=Never ;; esac
    kubectl --request-timeout=15s -n "$namespace" delete pod "$pod" --ignore-not-found > /dev/null 2>&1 || :
    kubectl --request-timeout=15s -n "$namespace" run "$pod" --image="$image" --image-pull-policy="$policy" --restart=Never --command -- \
        sh -c 'sleep 60 & kill $! 2> /dev/null && echo passed || echo refused' > /dev/null 2>&1 || return 0
    kubectl -n "$namespace" wait "pod/$pod" --for=jsonpath='{.status.phase}'=Succeeded --timeout=180s > /dev/null 2>&1 || :
    kubectl --request-timeout=15s -n "$namespace" logs "$pod" 2> /dev/null || :
    kubectl --request-timeout=15s -n "$namespace" delete pod "$pod" --wait=false > /dev/null 2>&1 || :
}

# How the domain gets its certificate, as the chart's Ingress values: the Secret named, the cluster's cert-manager, or
# the Traefik k3s brings, which then fetches it itself; nothing when the cluster has none of these.
find_certificate_values() {
    local issuer
    if [ -n "${JOURNAL_TLS_SECRET:-}" ]; then
        jq -n --arg secret "$JOURNAL_TLS_SECRET" '{tlsSecret: $secret}'
        return 0
    fi
    issuer=$(kubectl --request-timeout=15s get clusterissuers -o jsonpath='{.items[0].metadata.name}' 2> /dev/null) || issuer=
    if [ -n "$issuer" ]; then
        jq -n --arg issuer "$issuer" '{tlsSecret: "journal-tls", annotations: {"cert-manager.io/cluster-issuer": $issuer}}'
    elif serve_certificates_with_traefik "$1"; then
        jq -n '{annotations: {"traefik.ingress.kubernetes.io/router.tls": "true",
            "traefik.ingress.kubernetes.io/router.tls.certresolver": "journal"},
            plainAnnotations: {"traefik.ingress.kubernetes.io/router.entrypoints": "web"}}'
    else
        echo '{}'
    fi
}

# Has the Traefik k3s brings fetch and renew certificates; its settings are left alone when someone made their own.
serve_certificates_with_traefik() {
    local settings
    kubectl --request-timeout=15s -n kube-system get helmchart traefik > /dev/null 2>&1 || return 1
    settings=$(kubectl --request-timeout=15s -n kube-system get helmchartconfig traefik -o jsonpath='{.spec.valuesContent}' 2> /dev/null) ||
        settings=
    case "$settings" in
        *certificatesResolvers:*journal:*) return 0 ;;
        ?*) return 1 ;;
    esac
    kubectl --request-timeout=15s apply -f "$1/installer/traefik-certificates.yaml" > /dev/null
}

# Takes away each data pod of an earlier try that never got ready, as Kubernetes does not replace one, with the set that
# would make it the same again; the next stage makes both anew on the same data. A journal that has run is left alone.
clear_stuck_data_pods() {
    ! kubectl --request-timeout=15s -n "$1" get deployment web > /dev/null 2>&1 || return 0
    clear_unready_data_pods "$1"
}

# Takes away each data pod that is not ready, with its set: Kubernetes waits for such a pod before it gives it another
# form. Its data stays, and the stage or the rollback that follows makes both anew.
clear_unready_data_pods() {
    local namespace=$1 pod
    for pod in $(find_unready_data_pods "$namespace"); do
        kubectl --request-timeout=15s -n "$namespace" delete statefulset "${pod%-0}" --cascade=orphan &&
            kubectl --request-timeout=15s -n "$namespace" delete pod "$pod" --force --grace-period=0 || return 1
    done > /dev/null 2>&1
}

# The names of the database and cache pods that are not ready.
find_unready_data_pods() {
    kubectl --request-timeout=15s -n "$1" get pods -l 'journal-role in (postgres,redis)' \
        -o jsonpath='{range .items[*]}{.metadata.name}={.status.containerStatuses[0].ready}{"\n"}{end}' |
        sed -n '/=true$/!s/=.*//p'
}

# Helm lets nothing follow a stage that was stopped halfway, so its unfinished record goes; the pods it made stay and the
# next stage puts them right.
clear_stopped_stage() {
    kubectl --request-timeout=15s -n "$1" delete secret --ignore-not-found \
        -l 'owner=helm,name=journal,status in (pending-install,pending-upgrade,pending-rollback)' > /dev/null 2>&1 || :
}

# Installs one stage of the chart and waits until its pods run and its jobs finished.
install_chart_stage() {
    local chart=$1 namespace=$2 values=$3 stage=$4
    shift 4
    clear_stopped_stage "$namespace"
    helm upgrade --install journal "$chart" --namespace "$namespace" --values "$values" --set-string "stage=$stage" \
        "$@" --wait --wait-for-jobs --timeout 20m
}

# The same for a stage that starts beside what runs: a pod that finds no room ends the wait, as what it waits for leaves
# only once that pod is ready.
install_stage_beside() {
    local namespace=$2 stage looks=0 pod
    install_chart_stage "$@" &
    stage=$!
    while kill -0 "$stage" 2> /dev/null; do
        sleep 0.2
        looks=$((looks + 1))
        [ "$((looks % 50))" -eq 5 ] || continue
        pod=$(find_pod_without_room "$namespace")
        [ -z "$pod" ] || end_waiting_stage "$stage" "$pod" || return 1
    done
    wait "$stage"
}

# Ends the stage that waits for a pod without room, and says which pod it is; always fails.
end_waiting_stage() {
    stop_process_tree "$1"
    print_text install.cluster_no_room pod "$2" >&2
    return 1
}

# The first pod that found no memory on any node for two minutes; nothing while each has its place.
find_pod_without_room() {
    kubectl --request-timeout=15s -n "$1" get pods -o json 2> /dev/null |
        jq -r --argjson now "$(date +%s)" --argjson patience 120 '[.items[] | select(.status.phase == "Pending")
            | .metadata.name as $pod | .status.conditions[]?
            | select(.type == "PodScheduled" and .status == "False" and (.message // "" | contains("Insufficient memory")))
            | select($now - (.lastTransitionTime | fromdateiso8601) >= $patience) | $pod] | first // empty' 2> /dev/null || :
}

# The address of the first node, where the journal answers on its node port without a domain.
find_node_address() {
    local addresses
    addresses=$(kubectl --request-timeout=15s get nodes -o jsonpath='{range .items[0].status.addresses[*]}{.type}={.address}{"\n"}{end}') ||
        return 1
    printf '%s\n' "$addresses" | sed -n 's/^ExternalIP=//p' | head -n 1 | grep . ||
        printf '%s\n' "$addresses" | sed -n 's/^InternalIP=//p' | head -n 1 | grep .
}

# The address of the cluster's DNS service, which agents' containers may ask.
cluster_dns_address() {
    kubectl --request-timeout=15s -n kube-system get service kube-dns -o jsonpath='{.spec.clusterIP}' 2> /dev/null | grep .
}

# Whether the images are built without Docker: it does not run here, and the cluster is the k3s of this machine.
builds_without_docker() {
    needs_k3s_rights "$1" && ! docker info --format '{{.ServerVersion}}' > /dev/null 2>&1
}

# Builds the journal's images of the release on this machine, named by the registry and the commit; without Docker
# they go straight into the k3s of this machine.
build_cluster_images() {
    local release=$1 registry=$2 commit=$3 context=$4 key=$5 jobs
    if builds_without_docker "$context"; then
        printf '%s' "$key" | run_k3s_build "$release" "$release" "$registry" "$commit"
        return
    fi
    jobs=$(count_build_jobs "$(docker info --format '{{.NCPU}}' 2> /dev/null)")
    build_cluster_app_image "$@" &&
        JOURNAL_GITHUB_KEY=$key docker build -f "$release/.docker/app/Dockerfile" --target credentials \
            --secret id=github_key,env=JOURNAL_GITHUB_KEY -t "$registry/credentials:$commit" "$release" &&
        docker build -f "$release/.docker/web/Dockerfile" -t "$registry/web:$commit" "$release" &&
        docker build -f "$release/.docker/hooks/Dockerfile" ${jobs:+--build-arg "BUILD_JOBS=$jobs"} \
            -t "$registry/hooks:$commit" "$release" &&
        docker build -f "$release/.docker/app/Dockerfile" --target tunnel -t "$registry/tunnel:$commit" "$release" &&
        docker build -f "$release/.docker/hooks/Dockerfile" ${jobs:+--build-arg "BUILD_JOBS=$jobs"} \
            --target artifact-viewer -t "$registry/artifact-viewer:$commit" "$release"
}

# Builds the app's image alone, with the extensions of the release in it:
#   build_cluster_app_image <release> <registry> <commit> <context> <key>
build_cluster_app_image() {
    local release=$1 registry=$2 commit=$3 context=$4 key=$5
    if builds_without_docker "$context"; then
        printf '%s' "$key" | run_k3s_build "$release" "$release" "$registry" "$commit" app
        return
    fi
    JOURNAL_GITHUB_KEY=$key docker build -f "$release/.docker/app/Dockerfile" --target app \
        --secret id=github_key,env=JOURNAL_GITHUB_KEY --build-arg VITE_REVERB_APP_KEY=journal6 \
        -t "$registry/app:$(print_app_tag "$release" "$commit")" "$release"
}

# Returns 1 when an image of the release holds a program that was built from other files, and names it in OTHER_PROGRAM;
# that image goes, so a next try builds it again. 2 when nobody could ask:
#   check_cluster_programs <release> <registry> <commit> <context>
check_cluster_programs() {
    local release=$1 registry=$2 commit=$3 context=$4 service status runner=run_in_docker_image
    ! builds_without_docker "$context" || runner=run_in_k3s_image
    for service in hooks artifact-viewer; do
        status=0
        check_program_sources "$release" "$service" "$registry/$service:$commit" "$runner" || status=$?
        [ "$status" -ne 1 ] || remove_cluster_image "$registry/$service:$commit" "$context"
        [ "$status" -eq 0 ] || return "$status"
    done
}

# Runs the code in one container of an image that k3s holds, which reaches no network, as root:
#   run_in_k3s_image <image> <code> <words...>
run_in_k3s_image() {
    local image=$1 code=$2 root=
    shift 2
    [ "$(id -u)" -eq 0 ] || root=sudo
    $root k3s ctr run --rm "$image" "journal-sources-$$" sh -c "$code" sh "$@"
}

# Every image of a release by name, one a line: list_cluster_images <release> <registry> <commit>
list_cluster_images() {
    local image
    printf '%s/app:%s\n' "$2" "$(print_app_tag "$1" "$3")"
    for image in credentials web hooks tunnel artifact-viewer; do
        printf '%s/%s:%s\n' "$2" "$image" "$3"
    done
}

# Gives the cluster the images named: pushed to the registry the install names, or loaded into the single-node cluster
# on this machine that kubectl's context names; nothing when it is neither: deliver_cluster_images <context> <image>...
deliver_cluster_images() {
    local context=$1 image
    shift
    ! builds_without_docker "$context" || return 0
    if [ -n "${JOURNAL_IMAGE_REGISTRY:-}" ]; then
        for image in "$@"; do
            docker push "$image" || return 1
        done
        return 0
    fi
    case "$context" in
        kind-*) kind load docker-image "$@" --name "${context#kind-}" ;;
        k3d-*) k3d image import "$@" -c "${context#k3d-}" ;;
        minikube) load_into_minikube "$@" ;;
        *) load_into_k3s "$@" ;;
    esac
}

# Runs the build of a machine without Docker as root, from the release named first.
run_k3s_build() {
    local release=$1 root=
    shift
    [ "$(id -u)" -eq 0 ] || root=sudo
    $root sh "$release/installer/lib/build-in-k3s.sh" "$@"
}

# Clears what earlier builds left: BuildKit's where the k3s of this machine is built for without Docker, else Docker's.
# The context is empty for a journal that runs in Docker.
clear_image_cache() {
    if [ -n "$2" ] && builds_without_docker "$2"; then
        run_k3s_build "$1" clear || :
    else
        docker builder prune -af > /dev/null 2>&1 || :
    fi
}

load_into_minikube() {
    local image
    for image in "$@"; do
        minikube image load "$image" || return 1
    done
}

# A k3s on this machine takes the images into its own store, as root, marked as ones to keep: a clean-up of unused images
# would take them away before the first pod uses them, and no registry has them.
load_into_k3s() {
    local root='' image
    command -v k3s > /dev/null 2>&1 || return 1
    [ "$(id -u)" -eq 0 ] || root=sudo
    docker save "$@" | $root k3s ctr images import - > /dev/null || return 1
    for image in "$@"; do
        $root k3s ctr images label "$image" io.cri-containerd.pinned=pinned > /dev/null || return 1
    done
}
