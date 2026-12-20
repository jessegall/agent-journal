#!/bin/sh
# Installs Agent Journal version 6 in a folder of its own and starts it; the first user is made on its /setup page.
#   curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/install.sh | sh
set -eu

main() {
    local repository branch private folder port location commit tools host=${JOURNAL_HOST:-localhost} machine_type=machine shown=no JOURNAL_BUNDLE JOURNAL_TEXTS JOURNAL_COMMANDS INSTALL_FAILURE INSTALL_WORK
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
    # shellcheck disable=SC2064
    trap "clean_up_install '$private'" EXIT
    command -v jq > /dev/null 2>&1 || print_text install.getting_jq >&2
    tools=$(provide_jq "$private")
    [ -z "$tools" ] || PATH=$tools:$PATH
    PATH=$(print_docker_path)
    commit=$(commit_of_release "$private/branch.tar.gz")
    [ -n "$commit" ] || fail "$(print_text install.no_commit)"
    if [ "${JOURNAL_PLACE:-}" = cluster ]; then
        install_into_cluster "$private/release" "$commit" no
        exit 0
    fi
    if can_show_menu; then
        command -v jq > /dev/null 2>&1 ||
            fail "$(print_text install.no_jq)"
        JOURNAL_BUNDLE=$private/release/resources/terminal
        export JOURNAL_BUNDLE
        load_screen_library "$JOURNAL_BUNDLE"
        hold_menu
        # A fault is kept until the held screen is given back, so its message stands on the user's own screen.
        INSTALL_FAILURE=$private/failure
        export INSTALL_FAILURE
        # shellcheck disable=SC2064
        trap "clean_up_shown_install '$private'" EXIT
        location=$(show_install_menu "$private/release" "$HOME/agent-journal" "$(choose_port "$HOME/agent-journal")") ||
            exit 1
        shown=yes
        folder=$(absolute_folder "$(read_location_value "$location" folder)")
        port=$(read_location_value "$location" address | sed 's/.*://')
        host=$(read_location_value "$location" address | sed 's/:[^:]*$//')
        machine_type=$(read_location_value "$location" place)
        JOURNAL_NAME=$(read_location_value "$location" name)
        JOURNAL_SYSTEM_BRIDGE=$(read_location_value "$location" bridge)
        JOURNAL_REACH=$(read_location_value "$location" reach)
        JOURNAL_DOMAIN=$(read_location_value "$location" domain)
        export JOURNAL_NAME JOURNAL_SYSTEM_BRIDGE JOURNAL_REACH JOURNAL_DOMAIN
        if [ "$machine_type" = cluster ]; then
            JOURNAL_ADDRESS=$(print_proxied_address)
            JOURNAL_DOMAIN=$(print_served_domain)
            # The name offered is this machine's, and the cluster is not this machine.
            JOURNAL_NAME=
            install_into_cluster "$private/release" "$commit" yes
            exit 0
        fi
    else
        require_docker
        [ "$host" = localhost ] || machine_type=server
        [ "$machine_type" = machine ] || host_points_here "$host" || fail "$(print_text menu.address_not_here host "$host")"
        folder=$(absolute_folder "${JOURNAL_FOLDER:-$HOME/agent-journal}")
        port=${APP_PORT:-$(choose_port "$folder")}
    fi
    require_free_port "$port" "$folder"
    allow_agents_docker "$private/release" "$shown"
    offer_replacement "$folder"
    if [ "$shown" = yes ]; then
        install_until_done "$private/release" "$folder" install-progress run_install_steps || fail "$(print_text install.nothing_more)"
        cd "$folder"
    else
        run_install_steps
    fi
    end_replacement "$folder" || keep_warning "$(print_text existing.undeleted folder "$(print_aside_folder "$folder")")"
    clear_install_location
    port=$(read_setting APP_PORT)
    if [ "$shown" = yes ]; then
        show_ready "$private/release" "$(print_setup_address "$(read_setting APP_URL)" "$(read_setting JOURNAL_SETUP_CODE)")" "$(remote_reach_line "$(read_setting APP_URL)")" \
            "$(print_text menu.installed_in folder "$folder")"
        store_build_cache_choice
        # A fault a later try got past is no longer one to show.
        rm -f -- "$INSTALL_FAILURE"
        release_menu
    fi
    print_warnings
    print_address "$(read_setting APP_URL)" "$folder"
}

# A journal in the cluster kubectl names, beside the screens when they were shown: its steps, then the address it
# answers at.
install_into_cluster() {
    local release=$1 commit=$2 shown=$3 context namespace registry address
    mkdir -p "$INSTALL_WORK"
    [ "$shown" = no ] || gain_cluster_rights "$release"
    use_k3s_config "$INSTALL_WORK"
    context=$(current_cluster) || fail "$(print_text install.cluster_silent)"
    can_get_images "$context" || fail "$(print_text install.cluster_images_unloaded)"
    namespace=$(cluster_namespace)
    registry=${JOURNAL_IMAGE_REGISTRY:-docker.io/journal}
    address=$(cluster_address) || fail "$(print_text install.cluster_no_address)"
    require_docker_engine
    if [ "$shown" = yes ]; then
        install_cluster_with_screens
    else
        echo "$(print_text install.cluster_named context "$context")"
        run_cluster_steps
        echo
    fi
    print_text install.running address "$address"
    print_text install.open_setup address "$(print_setup_address "$address" "$(read_cluster_setup_code "$namespace")")"
}

# The steps of a cluster install: its images, then its namespace and keys with the chart's first stage, and the other
# two, each waited for.
run_cluster_steps() {
    local values dns
    show_step images "$(print_text install.cluster_step_images)"
    provide_cluster_helm
    build_cluster_images "$release" "$registry" "$commit" || fail "$(print_text install.cluster_images_unbuilt)"
    deliver_cluster_images "$registry" "$commit" "$context" || fail "$(print_text install.cluster_images_unloaded)"
    show_step data "$(print_text install.cluster_step_data)"
    make_cluster_namespace "$namespace" || fail "$(print_text install.cluster_refused namespace "$namespace")"
    write_cluster_keys "$namespace" "$INSTALL_WORK" || fail "$(print_text install.cluster_refused namespace "$namespace")"
    dns=$(cluster_dns_address) || fail "$(print_text install.cluster_no_dns)"
    values=$(write_cluster_values "$INSTALL_WORK" "$commit" "$address" "$dns")
    clear_stuck_data_pods "$namespace" || fail "$(print_text install.cluster_refused namespace "$namespace")"
    start_cluster_stage data
    show_step schema "$(print_text install.cluster_step_schema)"
    start_cluster_stage schema
    show_step serve "$(print_text install.cluster_step_serve)"
    start_cluster_stage serve
    show_step finished ""
}

# One stage of the chart, waited for.
start_cluster_stage() {
    install_chart_stage "$release/installer/helm/journal" "$namespace" "$values" "$1" ||
        fail "$(print_text install.cluster_stage_failed namespace "$namespace")"
}

# The steps beside the progress screen, then the screen that says where the journal answers.
install_cluster_with_screens() {
    local reach=
    install_until_done "$release" "$INSTALL_WORK" install-cluster-progress run_cluster_steps ||
        fail "$(print_text install.nothing_more)"
    clear_install_location
    [ "$JOURNAL_REACH" != proxy ] || reach=$(print_text menu.proxy_to_port port "${JOURNAL_NODE_PORT:-30700}")
    show_ready "$release" "$(print_setup_address "$address" "$(read_cluster_setup_code "$namespace")")" "$reach" \
        "$(print_text menu.installed_in_cluster context "$context" namespace "$namespace")"
    # A fault a later try got past is no longer one to show.
    rm -f -- "$INSTALL_FAILURE"
    release_menu
}

# Asks for the user's password once when only an administrator reaches this machine's own cluster.
gain_cluster_rights() {
    needs_k3s_rights "$(cat "$INSTALL_WORK/cluster")" && ! is_admin_without_password || return 0
    gain_admin_rights "$1" "$(print_text install.cluster_rights)" || fail "$(print_text install.cluster_rights_refused)"
    keep_admin_rights "$$" > /dev/null 2>&1 &
}

# The address a cluster install gets when people reach it through a proxy of their own; else the one given, if any.
print_proxied_address() {
    if [ "$JOURNAL_REACH" = proxy ]; then
        echo "https://$JOURNAL_DOMAIN"
    else
        echo "${JOURNAL_ADDRESS:-}"
    fi
}

# The domain the cluster itself serves; nothing for the other ways to reach the journal.
print_served_domain() {
    [ "$JOURNAL_REACH" != served ] || echo "$JOURNAL_DOMAIN"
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
    node=$(find_node_address) || return 1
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
    docker compose version --short >/dev/null 2>&1 || fail "$(print_text install.compose_needed)"
}

# Docker itself, which builds the journal's images also for a cluster.
require_docker_engine() {
    command -v docker >/dev/null 2>&1 || fail "$(print_text install.docker_needed)"
    docker info --format '{{.ServerVersion}}' >/dev/null 2>&1 || fail "$(print_text install.docker_silent)"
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

# The port of the journal in the folder, which the one that replaces it keeps, or a free one.
choose_port() {
    local port
    port=$(find_journal_port "$1")
    [ -z "$port" ] || { echo "$port"; return; }
    find_free_port "${JOURNAL_FIRST_PORT:-54700}" || fail "$(print_text install.no_free_port)"
}

# The installation goes into a folder named by its whole path.
absolute_folder() {
    case "$1" in
        /*) echo "$1" ;;
        *) echo "$PWD/$1" ;;
    esac
}

require_free_port() {
    is_port_number "$1" || fail "$(print_text install.no_port_number port "$1")"
    ! is_port_taken_by_others "$1" "$2" || fail "$(print_text install.port_taken port "$1")"
}

# An installation already in the folder is replaced, with its containers and volumes, only when JOURNAL_REPLACE=yes; it is
# kept beside the folder until the new one is installed.
offer_replacement() {
    end_replacement "$1" || :
    [ -e "$1" ] || [ -L "$1" ] || return 0
    ! replace_confirmed_journal "$1" || return 0
    # An install that did not finish goes on in its folder, with its settings and data.
    ! is_unfinished_journal "$1" || return 0
    [ "${JOURNAL_REPLACE:-}" = yes ] || fail "$(print_text install.folder_exists folder "$1")"
    [ ! -L "$1" ] || fail "$(print_text install.folder_link folder "$1")"
    is_journal_folder "$1" || fail "$(print_text install.folder_foreign folder "$1")"
    confirm_storage_loss "$1"
    set_journal_aside "$1" || fail "$(print_text existing.not_stopped folder "$1")"
}

# What agents made lies in the installation's agent volume and in its projects folder; losing it takes a second yes.
confirm_storage_loss() {
    local storage typed
    storage=$(list_agent_storage "$1")
    [ -n "$storage" ] || return 0
    printf '%s\n' "$(print_text install.replace_deletes folder "$1")" "$storage" >&2
    [ "${JOURNAL_REPLACE_STORAGE:-}" != yes ] || return 0
    (: </dev/tty) 2>/dev/null || fail "$(print_text install.replace_unasked)"
    printf '%s ' "$(print_text install.replace_question)" >/dev/tty
    read -r typed </dev/tty || typed=
    [ "$typed" = yes ] || fail "$(print_text install.nothing_changed)"
}

move_release() {
    mkdir -p "$(dirname "$2")"
    mkdir -m 700 "$2"
    cp -Rp "$1/." "$2"
}

# Prepares the folder, downloads, installs and sets up the database, saying each step as it begins. The steps work with
# main's values: the release, the folder, the port, the branch and the commit.
run_install_steps() {
    show_step preparing "$(print_text install.step_preparing)"
    prepare_folder
    show_step downloading "$(print_text install.step_downloading)"
    download_services
    show_step installing "$(print_text install.step_installing)"
    start_services
    show_step database "$(print_text install.step_database)"
    migrate_database
    wait_for_install "http://127.0.0.1:$(read_setting APP_PORT)"
    build_agent_images
    # The commit is written last: a stopped install leaves an unfinished one, which its exit takes away.
    finish_install
    keep_installed_docker
    show_step finished ""
}

# Copies the release into the folder and writes its settings, once: a try again finds them and goes on in the folder.
prepare_folder() {
    if [ ! -f "$folder/.env" ]; then
        remember_made_folder "$folder" "$(find_missing_folder "$folder")"
        move_release "$private/release" "$folder"
        cd "$folder" || fail "$(print_text install.folder_unopened folder "$folder")"
        write_environment "$folder" "$port" "$host" "$machine_type"
        name_agent_profile
        fit_agents_docker
        widen_user_ids "$private/release" "$shown"
        remember_release "$repository" "$branch"
        write_credentials_key
    else
        replace_release_files "$private/release" "$folder"
    fi
    cd "$folder" || fail "$(print_text install.folder_unopened folder "$folder")"
}

# An install that goes on takes this release's files, and keeps the settings, keys and data it wrote before.
replace_release_files() {
    local release=$1 folder=$2 entry name
    for entry in "$release"/* "$release"/.[!.]*; do
        [ -e "$entry" ] || continue
        name=${entry##*/}
        ! list_kept_entries | grep -qx "$name" || continue
        rm -rf -- "${folder:?}/$name"
        cp -Rp "$entry" "$folder/$name"
    done
}

# Writes the installed commit and sets up the journal command and the updater; what could not be set up is kept for the
# last lines.
finish_install() {
    write_installed_commit "$commit"
    install_client "$private/release" "$commit" "$repository" "$branch" ||
        keep_warning "$(print_text install.no_command)"
    keep_client_jq "$tools" || keep_warning "$(print_text install.jq_not_kept)"
    install_updater "$folder" ||
        keep_warning "$(print_text install.no_updater folder "$folder")"
}

keep_warning() {
    mkdir -p "$INSTALL_WORK" && printf '%s\n' "$1" >> "$INSTALL_WORK/warnings"
}

# Runs a Docker step and keeps its bar at how far it is in hundredths, as the reader named first counts it from what the
# step printed, never moving back; what the step printed stays in the step's output.
run_with_progress() {
    local reader=$1 log worker done shown=0 printed=0 status=0
    shift
    # The log lies in the install's own folder, which every exit takes away, also when the step is stopped.
    mkdir -p "$INSTALL_WORK" && log=$(mktemp "$INSTALL_WORK/step-log.XXXXXXXX") || return 1
    "$@" > "$log" 2>&1 &
    worker=$!
    show_step_progress 0 100
    while kill -0 "$worker" 2> /dev/null; do
        done=$("$reader" "$log")
        if [ "$done" -gt "$shown" ]; then
            show_step_progress "$done" 100
            shown=$done
        fi
        printed=$(print_new_lines "$log" "$printed")
        sleep 0.2
    done
    wait "$worker" || status=$?
    [ "$status" -ne 0 ] || show_step_progress 100 100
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
    jq -R -s -r --argjson planned "$(list_build_steps)" -f "$JOURNAL_COMMANDS/installer/build-progress.jq" "$1" 2> /dev/null ||
        echo 0
}

# The build steps the journal's Dockerfiles plan, known before Docker starts the stages that hold them.
list_build_steps() {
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

# What the journal downloads and builds once.
download_services() {
    prepare_shared_folders || fail "$(print_text install.no_shared_folders)"
    remember_images_before
    run_with_progress build_progress fetch_images || fail "$(download_failure)"
}

# Why the download stopped: the download server out of reach, or else that it did not finish.
download_failure() {
    if curl -s --max-time 5 --output /dev/null "${JOURNAL_DOWNLOAD_SERVER:-https://registry-1.docker.io/v2/}"; then
        print_text install.download_unfinished
    else
        print_text install.download_server_unreachable
    fi
}

# The journal starts in steps: its database until it is healthy, then the rest, its bar counting the containers started.
start_services() {
    docker compose up -d --wait postgres || fail "$(print_text install.database_unstarted)"
    run_with_progress start_progress docker compose up -d --no-build || fail "$(print_text install.journal_unstarted)"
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
show_step_progress() {
    [ -z "${INSTALL_PROGRESS_FILE:-}" ] || mark_install_amount "$INSTALL_PROGRESS_FILE" "$1" "$2"
}

show_step() {
    if [ -n "${INSTALL_PROGRESS_FILE:-}" ]; then
        mark_install_step "$INSTALL_PROGRESS_FILE" "$1" "$2"
    elif [ -n "$2" ]; then
        echo "$2"
    fi
}

# A fresh database gets its tables before the first page is asked for.
migrate_database() {
    prepare_database || fail "$(print_text install.database_unprepared)"
}

wait_for_install() {
    wait_for_up "$1" 600 || fail "$(print_text install.journal_silent address "$1")"
}

print_address() {
    echo
    print_text install.running address "$1"
    remote_reach_line "$1"
    print_text install.open_setup address "$(print_setup_address "$1" "$(read_setting JOURNAL_SETUP_CODE)")"
    print_text install.folder_is folder "$2"
}

fail() {
    if [ -n "${INSTALL_FAILURE:-}" ]; then
        printf '%s\n' "$1" > "$INSTALL_FAILURE"
    else
        echo "$1" >&2
    fi
    exit 1
}

# Puts back the journal an install that did not finish was replacing, and deletes what the installer downloaded.
clean_up_install() {
    local INSTALL_WORK=$1/work
    finish_whatever_happens
    stop_running_step
    cd /
    end_started_replacement
    rm -rf -- "$1"
}

# The clean-up always goes to its end, so it puts the old journal back: a second Ctrl+C leaves it alone, and so does a
# part of it that fails. Bash gives a bare return in here the status of the stop, which would end it too.
finish_whatever_happens() {
    trap '' INT TERM HUP
    set +e
}

# The step that still ran when the installer was stopped ends with every program it started, before what it made goes.
stop_running_step() {
    local child
    for child in $(pgrep -P "$$" 2> /dev/null); do
        stop_process_tree "$child"
    done
    wait
}

# The exit of an install shown on screens: stops its work, gives the screen back and takes away what a stopped install
# made. It runs after main ended, so the values main kept are set again from the private folder.
clean_up_shown_install() {
    local INSTALL_WORK=$1/work JOURNAL_TEXTS=$1/release/resources/terminal/texts.tsv
    local JOURNAL_BUNDLE=$1/release/resources/terminal
    finish_whatever_happens
    stop_install_worker
    release_menu
    remove_made_folder
    cd /
    end_started_replacement
    remove_installed_docker
    [ ! -f "$1/failure" ] || cat "$1/failure" >&2
    rm -rf -- "$1"
}

main "$@"
