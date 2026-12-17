#!/bin/sh
# Installs Agent Journal version 6 in a folder of its own and starts it; the first user is made on its /setup page.
#   curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/install.sh | sh
set -eu

main() {
    local repository branch private folder port answers commit tools host=${JOURNAL_HOST:-localhost} place=machine shown=no JOURNAL_BUNDLE JOURNAL_TEXTS JOURNAL_COMMANDS INSTALL_FAILURE INSTALL_WORK
    umask 077
    branch=${JOURNAL_BRANCH:-version-6}
    repository=${JOURNAL_REPOSITORY:-https://github.com/jessegall/agent-journal}

    require_tools
    private=$(make_private_folder)
    # shellcheck disable=SC2064
    trap "rm -rf -- '$private'" EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    INSTALL_WORK=$private/work
    export INSTALL_WORK
    download_branch "$repository" "$branch" "$private/branch.tar.gz"
    unpack_branch "$private/branch.tar.gz" "$private/release"
    load_libraries "$private/release"
    JOURNAL_TEXTS=$private/release/resources/terminal/texts.tsv
    # A choice on a screen runs a step or shows a screen of the release, which the steps load their libraries from.
    JOURNAL_COMMANDS=$private/release
    export JOURNAL_TEXTS JOURNAL_COMMANDS
    command -v jq > /dev/null 2>&1 || text_of install.getting_jq >&2
    tools=$(provide_jq "$private")
    [ -z "$tools" ] || PATH=$tools:$PATH
    PATH=$(docker_search_path)
    commit=$(commit_of_release "$private/branch.tar.gz")
    [ -n "$commit" ] || fail "$(text_of install.no_commit)"
    if [ "${JOURNAL_PLACE:-}" = cluster ]; then
        install_into_cluster "$private/release" "$commit"
        exit 0
    fi
    if can_show_menu; then
        command -v jq > /dev/null 2>&1 ||
            fail "$(text_of install.no_jq)"
        JOURNAL_BUNDLE=$private/release/resources/terminal
        export JOURNAL_BUNDLE
        load_screen_library "$JOURNAL_BUNDLE"
        menu_hold
        # A fault is kept until the held screen is given back, so its message stands on the user's own screen.
        INSTALL_FAILURE=$private/failure
        export INSTALL_FAILURE
        # shellcheck disable=SC2064
        trap "clean_up_shown_install '$private'" EXIT
        answers=$(show_install_menu "$private/release" "$HOME/agent-journal" "$(find_free_port "${JOURNAL_FIRST_PORT:-54700}")") ||
            exit 1
        shown=yes
        folder=$(place_value "$answers" folder)
        port=$(place_value "$answers" address | sed 's/.*://')
        host=$(place_value "$answers" address | sed 's/:[^:]*$//')
        place=$(place_value "$answers" place)
        JOURNAL_NAME=$(place_value "$answers" name)
        JOURNAL_SYSTEM_BRIDGE=$(place_value "$answers" bridge)
        JOURNAL_REACH=$(place_value "$answers" reach)
        JOURNAL_DOMAIN=$(place_value "$answers" domain)
        export JOURNAL_NAME JOURNAL_SYSTEM_BRIDGE JOURNAL_REACH JOURNAL_DOMAIN
    else
        require_docker
        [ "$host" = localhost ] || place=server
        [ "$place" = machine ] || host_points_here "$host" || fail "$(text_of menu.address_not_here host "$host")"
        folder=${JOURNAL_FOLDER:-$HOME/agent-journal}
        port=${APP_PORT:-$(choose_port)}
    fi
    folder=$(absolute_folder "$folder")
    check_port "$port"
    allow_agents_docker "$private/release" "$shown"
    offer_replacement "$folder"
    if [ "$shown" = yes ]; then
        install_until_done "$private/release" "$folder" || fail "$(text_of install.nothing_more)"
        cd "$folder"
    else
        run_install_steps
    fi
    forget_install_place
    port=$(read_setting APP_PORT)
    if [ "$shown" = yes ]; then
        show_ready "$private/release" "$(read_setting APP_URL)" "$folder"
        # A fault a later try got past is no longer one to show.
        rm -f -- "$INSTALL_FAILURE"
        menu_release
    fi
    print_warnings
    print_address "$(read_setting APP_URL)" "$folder"
}

# A journal in the cluster kubectl names: its namespace and keys, then the chart's three stages, each waited for, and
# the address it answers at.
install_into_cluster() {
    local release=$1 commit=$2 context namespace registry values stage address dns
    mkdir -p "$INSTALL_WORK"
    use_k3s_config "$INSTALL_WORK"
    context=$(current_cluster) || fail "$(text_of install.cluster_silent)"
    echo "$(text_of install.cluster_named context "$context")"
    provide_cluster_helm
    namespace=${JOURNAL_NAMESPACE:-agent-journal}
    registry=${JOURNAL_IMAGE_REGISTRY:-docker.io/journal}
    address=$(cluster_address) || fail "$(text_of install.cluster_no_address)"
    require_docker_engine
    echo "$(text_of install.cluster_step_images)"
    build_cluster_images "$release" "$registry" "$commit" || fail "$(text_of install.cluster_images_unbuilt)"
    deliver_cluster_images "$registry" "$commit" "$context" || fail "$(text_of install.cluster_images_unloaded)"
    make_cluster_namespace "$namespace" || fail "$(text_of install.cluster_refused namespace "$namespace")"
    write_cluster_keys "$namespace" "$INSTALL_WORK" || fail "$(text_of install.cluster_refused namespace "$namespace")"
    dns=$(cluster_dns_address) || fail "$(text_of install.cluster_no_dns)"
    values=$(write_cluster_values "$INSTALL_WORK" "$commit" "$address" "$dns")
    for stage in data schema serve; do
        echo "$(text_of "install.cluster_step_$stage")"
        install_chart_stage "$release/installer/helm/journal" "$namespace" "$values" "$stage" ||
            fail "$(text_of install.cluster_stage_failed namespace "$namespace")"
    done
    echo
    text_of install.running address "$address"
    text_of install.open_setup address "$address"
}

# A helm 3 on the PATH, downloaded for the install when the machine has none.
provide_cluster_helm() {
    local tools
    tools=$(provide_helm "$private")
    [ -z "$tools" ] || PATH=$tools:$PATH
    helm_is_three || fail "$(text_of install.helm_needed)"
}

make_cluster_namespace() {
    kubectl --request-timeout=15s get namespace "$1" > /dev/null 2>&1 ||
        kubectl --request-timeout=15s create namespace "$1" > /dev/null
}

# Where people open the journal: the address given, its domain, or the first node's address on the journal's node port.
cluster_address() {
    local node
    if [ -n "${JOURNAL_ADDRESS:-}" ]; then
        echo "${JOURNAL_ADDRESS%/}"
        return 0
    fi
    if [ -n "${JOURNAL_DOMAIN:-}" ]; then
        echo "https://$JOURNAL_DOMAIN"
        return 0
    fi
    node=$(node_address) || return 1
    echo "http://$node:${JOURNAL_NODE_PORT:-30700}"
}

# The chart's values of this install as a file, which Helm reads as YAML.
write_cluster_values() {
    local folder=$1 commit=$2 address=$3 dns=$4
    jq -n --arg dns "$dns" --arg commit "$commit" --arg name "${JOURNAL_NAME:-Agent Journal}" --arg domain "${JOURNAL_DOMAIN:-}" \
        --arg address "$address" --arg port "${JOURNAL_NODE_PORT:-30700}" --arg registry "$registry" \
        --arg cpu "${JOURNAL_AGENTS_MAX_CPU:-}" --arg memory "${JOURNAL_AGENTS_MAX_MEMORY:-}" \
        --arg apparmor "${JOURNAL_APPARMOR:-}" -f "$JOURNAL_COMMANDS/installer/cluster-values.jq" > "$folder/values.json"
    echo "$folder/values.json"
}

# The journal runs in Docker with Compose; nothing is installed without both, nor without the tools that fetch it.
require_tools() {
    local tool
    for tool in curl tar head od base64 tr; do
        # A text before the journal's files are on this machine, so no texts file can hold it.
        command -v "$tool" >/dev/null 2>&1 || fail "$tool is needed to install the journal: install it first."
    done
    # A text before the journal's files are on this machine, so no texts file can hold it.
    [ -r /dev/urandom ] || fail "This machine gives no random bytes in /dev/urandom."
}

# Without a user at the screen Docker is checked here; with one, the check screen shows each check as it runs.
require_docker() {
    require_docker_engine
    docker compose version --short >/dev/null 2>&1 || fail "$(text_of install.compose_needed)"
}

# Docker itself, which builds the journal's images also for a cluster.
require_docker_engine() {
    command -v docker >/dev/null 2>&1 || fail "$(text_of install.docker_needed)"
    docker info --format '{{.ServerVersion}}' >/dev/null 2>&1 || fail "$(text_of install.docker_silent)"
}

# A folder only the installing user reads, for the download; it is removed on every exit.
make_private_folder() {
    mktemp -d "${TMPDIR:-/tmp}/journal-install.XXXXXXXX"
}

# The download and unpack steps are the installer's own: they run before the branch's scripts/lib/release.sh exists.
download_branch() {
    local status code=0
    # A text before the journal's files are on this machine, so no texts file can hold it.
    echo "Downloading Agent Journal ($2)"
    status=$(curl -fsL --retry 3 --connect-timeout 15 -w '%{http_code}' "$1/archive/refs/heads/$2.tar.gz" -o "$3") ||
        code=$?
    # A missing archive answers 404 over the web, and curl ends with 37 for a file address that is not there.
    case "$code:$status" in
        0:*) ;;
        # A text before the journal's files are on this machine, so no texts file can hold it.
        *:404 | 37:*) fail "There is no version $2 of Agent Journal: check the install line, then run it again." ;;
        # A text before the journal's files are on this machine, so no texts file can hold it.
        *) fail "Agent Journal could not be downloaded: check this machine's internet connection, then run the install line again." ;;
    esac
}

# The release keeps the modes its files have in the repository: the install's narrow umask is for what it writes itself.
unpack_branch() {
    mkdir -m 700 "$2"
    tar -xzpf "$1" --strip-components=1 -C "$2"
}

# The shell code the installer shares with the rest of the project comes from the downloaded branch.
load_libraries() {
    # shellcheck disable=SC1091
    . "$1/installer/lib/libraries.sh"
    load_installer_libraries "$1"
}

# The journal keeps where it was installed from, so a machine that links a folder installs its client from there too.
remember_release() {
    set_setting JOURNAL_REPOSITORY "$1"
    set_setting JOURNAL_BRANCH "$2"
}

# The menu shows when a person sits at a terminal and names neither folder nor port; a headless install names them.
can_show_menu() {
    [ -z "${JOURNAL_FOLDER:-}" ] && [ -z "${APP_PORT:-}" ] || return 1
    (: </dev/tty) 2>/dev/null
}

# The screens draw on the terminal, through the library the branch shares with the local terminal, from the screens
# written ahead of time.
# The screens' library is loaded where the installer runs, so the screens after the first questions find it too.
load_screen_library() {
    # shellcheck disable=SC1091
    . "$1/lib/menu.sh"
}

show_install_menu() {
    install_menu_run "$1" "$2" "localhost:$3"
}

choose_port() {
    find_free_port "${JOURNAL_FIRST_PORT:-54700}" || fail "$(text_of install.no_free_port)"
}

# The installation goes into a folder named by its whole path.
absolute_folder() {
    case "$1" in
        /*) echo "$1" ;;
        *) echo "$PWD/$1" ;;
    esac
}

check_port() {
    is_port_number "$1" || fail "$(text_of install.no_port_number port "$1")"
    ! is_port_taken "$1" || fail "$(text_of install.port_taken port "$1")"
}

# An installation already in the folder is removed, with its containers and volumes, only when JOURNAL_REPLACE=yes.
offer_replacement() {
    [ -e "$1" ] || [ -L "$1" ] || return 0
    ! replace_confirmed_journal "$1" || return 0
    # An install that did not finish goes on in its folder, with its settings and data.
    ! holds_unfinished_journal "$1" || return 0
    [ "${JOURNAL_REPLACE:-}" = yes ] || fail "$(text_of install.folder_exists folder "$1")"
    [ ! -L "$1" ] || fail "$(text_of install.folder_link folder "$1")"
    holds_journal "$1" || fail "$(text_of install.folder_foreign folder "$1")"
    confirm_storage_loss "$1"
    [ ! -f "$1/compose.yaml" ] || (cd "$1" && docker compose down --volumes --remove-orphans)
    rm -rf "$1"
}

# What agents made lies in the installation's agent volume and in its projects folder; losing it takes a second yes.
confirm_storage_loss() {
    local storage answer
    storage=$(list_agent_storage "$1")
    [ -n "$storage" ] || return 0
    printf '%s\n' "$(text_of install.replace_deletes folder "$1")" "$storage" >&2
    [ "${JOURNAL_REPLACE_STORAGE:-}" != yes ] || return 0
    (: </dev/tty) 2>/dev/null || fail "$(text_of install.replace_unasked)"
    printf '%s ' "$(text_of install.replace_question)" >/dev/tty
    read -r answer </dev/tty || answer=
    [ "$answer" = yes ] || fail "$(text_of install.nothing_changed)"
}

place_release() {
    mkdir -p "$(dirname "$2")"
    mkdir -m 700 "$2"
    cp -Rp "$1/." "$2"
}

# Prepares the folder, downloads, installs and sets up the database, saying each step as it begins. The steps work with
# main's values: the release, the folder, the port, the branch and the commit.
run_install_steps() {
    report_step preparing "$(text_of install.step_preparing)"
    prepare_folder
    report_step downloading "$(text_of install.step_downloading)"
    download_services
    report_step installing "$(text_of install.step_installing)"
    start_services
    report_step database "$(text_of install.step_database)"
    migrate_database
    wait_for_install "http://127.0.0.1:$(read_setting APP_PORT)"
    build_agent_images
    # The commit is written last: a stopped install leaves an unfinished one, which its exit takes away.
    finish_install
    keep_installed_docker
    report_step finished ""
}

# Copies the release into the folder and writes its settings, once: a try again finds them and goes on in the folder.
prepare_folder() {
    if [ ! -f "$folder/.env" ]; then
        remember_made_folder "$folder" "$(first_missing_folder "$folder")"
        place_release "$private/release" "$folder"
        cd "$folder" || fail "$(text_of install.folder_unopened folder "$folder")"
        write_environment "$folder" "$port" "$host" "$place"
        name_agent_profile
        fit_agents_docker
        widen_user_ids "$private/release" "$shown"
        remember_release "$repository" "$branch"
        write_credentials_key
    else
        place_release_over "$private/release" "$folder"
    fi
    cd "$folder" || fail "$(text_of install.folder_unopened folder "$folder")"
}

# An install that goes on takes this release's files, and keeps the settings, keys and data it wrote before.
place_release_over() {
    local release=$1 folder=$2 entry name
    for entry in "$release"/* "$release"/.[!.]*; do
        [ -e "$entry" ] || continue
        name=${entry##*/}
        ! kept_entries | grep -qx "$name" || continue
        rm -rf -- "${folder:?}/$name"
        cp -Rp "$entry" "$folder/$name"
    done
}

# Writes the installed commit and sets up the journal command and the updater; what could not be set up is kept for the
# last lines.
finish_install() {
    write_installed_commit "$commit"
    install_client "$private/release" "$commit" "$repository" "$branch" ||
        keep_warning "$(text_of install.no_command)"
    keep_client_jq "$tools" || keep_warning "$(text_of install.jq_not_kept)"
    install_updater "$folder" ||
        keep_warning "$(text_of install.no_updater folder "$folder")"
}

keep_warning() {
    mkdir -p "$INSTALL_WORK" && printf '%s\n' "$1" >> "$INSTALL_WORK/warnings"
}

# Runs a Docker step and keeps its bar at how far it is in hundredths, as the reader named first counts it from what the
# step printed, never moving back; what the step printed stays in the step's output.
report_while() {
    local reader=$1 log worker done shown=0 printed=0 status=0
    shift
    # The log lies in the install's own folder, which every exit takes away, also when the step is stopped.
    mkdir -p "$INSTALL_WORK" && log=$(mktemp "$INSTALL_WORK/step-log.XXXXXXXX") || return 1
    "$@" > "$log" 2>&1 &
    worker=$!
    report_amount 0 100
    while kill -0 "$worker" 2> /dev/null; do
        done=$("$reader" "$log")
        if [ "$done" -gt "$shown" ]; then
            report_amount "$done" 100
            shown=$done
        fi
        printed=$(print_new_lines "$log" "$printed")
        sleep 1
    done
    wait "$worker" || status=$?
    [ "$status" -ne 0 ] || report_amount 100 100
    print_new_lines "$log" "$printed" > /dev/null
    rm -f -- "$log"
    return "$status"
}

# Prints what the log gained after the first bytes already printed, to standard error so the details show it as it
# comes, and prints how many bytes are printed now.
print_new_lines() {
    local size
    size=$(wc -c < "$1" | tr -d ' ')
    tail -c "+$(($2 + 1))" "$1" | head -c "$((size - $2))" >&2
    printf '%s\n' "$size"
}

# How far the downloads and the build are, in hundredths, from what Docker printed: the images downloaded of those it
# began to download fill the first fifth, and the build steps Docker finished of those its stages count fill the rest.
build_progress() {
    jq -R -s -r --argjson planned "$(planned_build_steps)" -f "$JOURNAL_COMMANDS/installer/build-progress.jq" "$1" 2> /dev/null ||
        echo 0
}

# The build steps the journal's Dockerfiles plan, known before Docker starts the stages that hold them.
planned_build_steps() {
    cat .docker/app/Dockerfile .docker/web/Dockerfile 2> /dev/null | grep -cE '^(FROM|RUN|COPY|ADD|WORKDIR)[[:space:]]' || :
}

# Downloads the images and builds the journal's own, as one run the bar follows.
fetch_images() {
    docker compose pull --ignore-buildable && docker compose build
}

# What the install could not set up, under the journal's address.
print_warnings() {
    [ ! -f "$INSTALL_WORK/warnings" ] || cat "$INSTALL_WORK/warnings"
}

# The images Docker held before the install downloads or builds any, so a stopped install removes only those it added;
# a try again keeps the record of the first try.
remember_images_before() {
    [ ! -f "$INSTALL_WORK/images-before" ] || return 0
    mkdir -p "$INSTALL_WORK" && docker image ls -q --no-trunc > "$INSTALL_WORK/images-before" 2> /dev/null || :
}

# What the journal downloads and builds once.
download_services() {
    prepare_backups_folder || fail "$(text_of install.no_backups_folder)"
    remember_images_before
    report_while build_progress fetch_images || fail "$(download_failure)"
}

# Why the download stopped: the download server out of reach, or else that it did not finish.
download_failure() {
    if curl -s --max-time 5 --output /dev/null "${JOURNAL_DOWNLOAD_SERVER:-https://registry-1.docker.io/v2/}"; then
        text_of install.download_unfinished
    else
        text_of install.download_server_unreachable
    fi
}

# The journal starts in steps: its database until it is healthy, then the rest, its bar counting the containers started.
start_services() {
    docker compose up -d --wait postgres || fail "$(text_of install.database_unstarted)"
    report_while start_progress docker compose up -d --no-build || fail "$(text_of install.journal_unstarted)"
}

# How far starting is, in hundredths: the containers Compose says it started of all the journal runs, below 100.
start_progress() {
    local total started
    total=$(docker compose config --format json 2> /dev/null | jq '[.services[] | (.scale // .deploy.replicas // 1)] | add // 0' 2> /dev/null)
    started=$(sed -E -n 's/^ *Container ([^ ]+) (Started|Healthy|Running) *$/\1/p' "$1" | sort -u | wc -l | tr -d ' ')
    [ "${total:-0}" -gt 0 ] || { echo 0; return; }
    echo $(( started * 100 / total > 99 ? 99 : started * 100 / total ))
}

# A step that begins is said on its own line, or marked on the progress screen when one shows the steps.
# How far the step in hand is, for its bar: nothing without the progress screen.
report_amount() {
    [ -z "${INSTALL_PROGRESS_FILE:-}" ] || mark_install_amount "$INSTALL_PROGRESS_FILE" "$1" "$2"
}

report_step() {
    if [ -n "${INSTALL_PROGRESS_FILE:-}" ]; then
        mark_install_step "$INSTALL_PROGRESS_FILE" "$1" "$2"
    elif [ -n "$2" ]; then
        echo "$2"
    fi
}

# A fresh database gets its tables before the first page is asked for.
migrate_database() {
    docker compose exec -T app php artisan migrate --force || fail "$(text_of install.database_unprepared)"
}

# The agent images build in the background, so a first sign-in finds them ready; a failed start only means it builds then.
build_agent_images() {
    docker compose exec -T app php artisan agent-images:build || :
}

wait_for_install() {
    wait_for_up "$1" 600 || fail "$(text_of install.journal_silent address "$1")"
}

print_address() {
    echo
    text_of install.running address "$1"
    remote_reach_line "$1"
    text_of install.open_setup address "$1"
    text_of install.folder_is folder "$2"
}

fail() {
    if [ -n "${INSTALL_FAILURE:-}" ]; then
        printf '%s\n' "$1" > "$INSTALL_FAILURE"
    else
        echo "$1" >&2
    fi
    exit 1
}

# The exit of an install shown on screens: stops its work, gives the screen back and takes away what a stopped install
# made. It runs after main ended, so the values main kept are set again from the private folder.
clean_up_shown_install() {
    local INSTALL_WORK=$1/work JOURNAL_TEXTS=$1/release/resources/terminal/texts.tsv
    local JOURNAL_BUNDLE=$1/release/resources/terminal
    stop_install_worker
    menu_release
    remove_made_folder
    remove_installed_docker
    [ ! -f "$1/failure" ] || cat "$1/failure" >&2
    rm -rf -- "$1"
}

main "$@"
