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
    tools=$(provide_jq "$private")
    [ -z "$tools" ] || PATH=$tools:$PATH
    INSTALL_WORK=$private/work
    export INSTALL_WORK
    download_branch "$repository" "$branch" "$private/branch.tar.gz"
    unpack_branch "$private/branch.tar.gz" "$private/release"
    load_libraries "$private/release"
    JOURNAL_TEXTS=$private/release/resources/terminal/texts.tsv
    # A choice on a screen runs a step or shows a screen of the release, which the steps load their libraries from.
    JOURNAL_COMMANDS=$private/release
    export JOURNAL_TEXTS JOURNAL_COMMANDS
    PATH=$(docker_search_path)
    commit=$(commit_of_release "$private/branch.tar.gz")
    [ -n "$commit" ] || fail "$(text_of install.no_commit)"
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
        trap "stop_install_worker; menu_release; remove_made_folder; remove_installed_docker; [ ! -f '$private/failure' ] || cat '$private/failure' >&2; rm -rf -- '$private'" EXIT
        answers=$(show_install_menu "$private/release" "$HOME/agent-journal" "$(find_free_port "${JOURNAL_FIRST_PORT:-54700}")") ||
            exit 1
        shown=yes
        folder=$(place_value "$answers" folder)
        port=$(place_value "$answers" address | sed 's/.*://')
        host=$(place_value "$answers" address | sed 's/:[^:]*$//')
        place=$(place_value "$answers" place)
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

# The screens need jq; a machine without it gets the pinned release for its system, checked by its sum, for this run.
provide_jq() {
    local asset sum
    command -v jq >/dev/null 2>&1 && return 0
    asset=$(jq_asset) || return 0
    sum=$(jq_sum "$asset")
    mkdir -p "$1/bin"
    # A text before the journal's files are on this machine, so no texts file can hold it.
    echo "Getting jq for the installer's screens" >&2
    curl -fsSL --retry 3 --connect-timeout 15 "https://github.com/jqlang/jq/releases/download/jq-1.7.1/$asset" -o "$1/bin/jq" ||
        return 0
    chmod 700 "$1/bin/jq"
    if [ "$(sha256_of "$1/bin/jq")" != "$sum" ] || ! "$1/bin/jq" --version > /dev/null 2>&1; then
        rm -f "$1/bin/jq"
        return 0
    fi
    echo "$1/bin"
}

# The name of jq's release file for this system; none for a system it has no file for.
jq_asset() {
    local system machine
    case "$(uname -s)" in Linux) system=linux ;; Darwin) system=macos ;; *) return 1 ;; esac
    case "$(uname -m)" in x86_64 | amd64) machine=amd64 ;; aarch64 | arm64) machine=arm64 ;; *) return 1 ;; esac
    echo "jq-$system-$machine"
}

# The SHA-256 sum jq 1.7.1 publishes for the release file.
jq_sum() {
    case "$1" in
    jq-linux-amd64) echo 5942c9b0934e510ee61eb3e30273f1b3fe2590df93933a93d7c58b81d19c8ff5 ;;
    jq-linux-arm64) echo 4dd2d8a0661df0b22f1bb9a1f9830f06b6f3b8f7d91211a1ef5d7c4f06a8b4a5 ;;
    jq-macos-amd64) echo 4155822bbf5ea90f5c79cf254665975eb4274d426d0709770c21774de5407443 ;;
    jq-macos-arm64) echo 0bbe619e663e0de2c550be2fe0d240d076799d6f8a652b70fa04aea8a8362e8a ;;
    esac
}

# The SHA-256 sum of a file, with the tool this system has.
sha256_of() {
    if command -v sha256sum >/dev/null 2>&1; then
        sha256sum "$1" | cut -d ' ' -f 1
    else
        shasum -a 256 "$1" | cut -d ' ' -f 1
    fi
}

# Without a user at the screen Docker is checked here; with one, the check screen shows each check as it runs.
require_docker() {
    command -v docker >/dev/null 2>&1 || fail "$(text_of install.docker_needed)"
    docker info --format '{{.ServerVersion}}' >/dev/null 2>&1 || fail "$(text_of install.docker_silent)"
    docker compose version --short >/dev/null 2>&1 || fail "$(text_of install.compose_needed)"
}

# A folder only the installing user reads, for the download; it is removed on every exit.
make_private_folder() {
    mktemp -d "${TMPDIR:-/tmp}/journal-install.XXXXXXXX"
}

# The download and unpack steps are the installer's own: they run before the branch's scripts/lib/release.sh exists.
download_branch() {
    # A text before the journal's files are on this machine, so no texts file can hold it.
    echo "Downloading Agent Journal ($2)"
    curl -fL --retry 3 --connect-timeout 15 --progress-bar "$1/archive/refs/heads/$2.tar.gz" -o "$3" ||
        # A text before the journal's files are on this machine, so no texts file can hold it.
        fail "Agent Journal could not be downloaded: check this machine's internet connection, then run the install line again."
}

unpack_branch() {
    mkdir -m 700 "$2"
    tar -xzf "$1" --strip-components=1 -C "$2"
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
    cp -R "$1/." "$2"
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
    finish_install
    report_step database "$(text_of install.step_database)"
    migrate_database
    wait_for_install "http://127.0.0.1:$(read_setting APP_PORT)"
    keep_installed_docker
    report_step finished ""
}

# Copies the release into the folder and writes its settings, once: a try again finds them and goes on in the folder.
prepare_folder() {
    if [ ! -f "$folder/.env" ]; then
        place_release "$private/release" "$folder"
        remember_made_folder "$folder"
        cd "$folder" || fail "$(text_of install.folder_unopened folder "$folder")"
        write_environment "$folder" "$port" "$host" "$place"
        name_agent_profile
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
        cp -R "$entry" "$folder/$name"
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

# Runs a Docker step and says, while it runs, which image it is downloading or building, such as Downloading postgres;
# what the step printed stays in the step's output.
report_while() {
    local log worker total done shown= status=0
    log=$(mktemp) || return 1
    "$@" > "$log" 2>&1 &
    worker=$!
    total=$(image_count)
    while kill -0 "$worker" 2> /dev/null; do
        done=$(images_ready "$log")
        if [ "$done" != "$shown" ]; then
            report_amount "$done" "$total"
            shown=$done
        fi
        sleep 1
    done
    wait "$worker" || status=$?
    cat "$log"
    rm -f -- "$log"
    return "$status"
}

# How many images the journal runs on, each downloaded or built once.
image_count() {
    sed -n 's/^ *image: *//p' compose.yaml | sort -u | wc -l | tr -d ' '
}

# How many images Compose has downloaded or built so far.
images_ready() {
    sed -E -n 's/^ *Image ([^ ]+) (Pulled|Built) *$/\1/p' "$1" | sort -u | wc -l | tr -d ' '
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
    prepare_backups_folder || fail "$(text_of install.no_backups_folder)"
    report_while fetch_images || fail "$(text_of install.download_unfinished)"
}

# The journal starts in steps: its database until it is healthy, then the rest.
start_services() {
    docker compose up -d --wait postgres || fail "$(text_of install.database_unstarted)"
    docker compose up -d --no-build || fail "$(text_of install.journal_unstarted)"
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

main "$@"
