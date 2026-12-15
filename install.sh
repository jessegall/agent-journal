#!/bin/sh
# Installs Agent Journal version 6 in a folder of its own and starts it; the first user is made on its /setup page.
#   curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/install.sh | sh
set -eu

main() {
    local repository branch private folder port answers commit tools shown=no JOURNAL_BUNDLE INSTALL_FAILURE INSTALL_WORK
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
    PATH=$(docker_search_path)
    commit=$(commit_of_release "$private/branch.tar.gz")
    [ -n "$commit" ] || fail "The download holds no commit: it is not a branch tarball from GitHub."
    if can_show_menu; then
        command -v jq > /dev/null 2>&1 ||
            fail "The installer's screens need jq, which could not be fetched for this machine. Install jq (for example: sudo apt install jq), then run the install line again."
        JOURNAL_BUNDLE=$private/release/resources/terminal
        export JOURNAL_BUNDLE
        load_screen_library "$JOURNAL_BUNDLE"
        menu_hold
        # A fault is kept until the held screen is given back, so its message stands on the user's own screen.
        INSTALL_FAILURE=$private/failure
        export INSTALL_FAILURE
        # shellcheck disable=SC2064
        trap "stop_install_worker; menu_release; remove_installed_docker; [ ! -f '$private/failure' ] || cat '$private/failure' >&2; rm -rf -- '$private'" EXIT
        answers=$(show_install_menu "$private/release" "$HOME/agent-journal" "$(find_free_port "${JOURNAL_FIRST_PORT:-54700}")") ||
            exit 1
        shown=yes
        folder=$(place_value "$answers" folder)
        port=$(place_value "$answers" address | sed 's/.*://')
    else
        require_docker
        folder=${JOURNAL_FOLDER:-$HOME/agent-journal}
        port=${APP_PORT:-$(choose_port)}
    fi
    folder=$(absolute_folder "$folder")
    check_port "$port"
    allow_agents_docker "$private/release" "$shown"
    offer_replacement "$folder"
    if [ "$shown" = yes ]; then
        install_until_done "$private/release" "$folder" || fail "Nothing more was done. Run the install line again to go on."
        cd "$folder"
    else
        run_install_steps
    fi
    forget_install_place
    port=$(read_setting APP_PORT)
    if [ "$shown" = yes ]; then
        show_ready "$private/release" "http://localhost:$port" "$folder"
        # A fault a later try got past is no longer one to show.
        rm -f -- "$INSTALL_FAILURE"
        menu_release
    fi
    print_warnings
    print_address "http://localhost:$port" "$folder"
}

# The journal runs in Docker with Compose; nothing is installed without both, nor without the tools that fetch it.
require_tools() {
    local tool
    for tool in curl tar head od base64 tr; do
        command -v "$tool" >/dev/null 2>&1 || fail "$tool is needed to install the journal: install it first."
    done
    [ -r /dev/urandom ] || fail "This machine gives no random bytes in /dev/urandom."
}

# The screens need jq; a machine without it gets the pinned release for its system, checked by its sum, for this run.
provide_jq() {
    local asset sum
    command -v jq >/dev/null 2>&1 && return 0
    asset=$(jq_asset) || return 0
    sum=$(jq_sum "$asset")
    mkdir -p "$1/bin"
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
    command -v docker >/dev/null 2>&1 || fail "Docker is needed: install Docker Desktop or Docker Engine first."
    docker info --format '{{.ServerVersion}}' >/dev/null 2>&1 || fail "Docker does not answer: start Docker, then run this again."
    docker compose version --short >/dev/null 2>&1 || fail "Docker Compose is needed: install the compose plugin first."
}

# A folder only the installing user reads, for the download; it is removed on every exit.
make_private_folder() {
    mktemp -d "${TMPDIR:-/tmp}/journal-install.XXXXXXXX"
}

# The download and unpack steps are the installer's own: they run before the branch's scripts/lib/release.sh exists.
download_branch() {
    echo "Downloading Agent Journal ($2)"
    curl -fL --retry 3 --connect-timeout 15 --progress-bar "$1/archive/refs/heads/$2.tar.gz" -o "$3" ||
        fail "Agent Journal could not be downloaded: check this machine's internet connection, then run the install line again."
}

unpack_branch() {
    mkdir -m 700 "$2"
    tar -xzf "$1" --strip-components=1 -C "$2"
}

# The shell code the installer shares with the rest of the project comes from the downloaded branch.
load_libraries() {
    local library
    for library in settings random ports networks lock installation release templates; do
        # shellcheck disable=SC1090
        . "$1/scripts/lib/$library.sh"
    done
    # shellcheck disable=SC1091
    . "$1/installer/lib/install-menu.sh"
    # shellcheck disable=SC1091
    . "$1/installer/lib/install-existing.sh"
    # shellcheck disable=SC1091
    . "$1/installer/lib/install-docker.sh"
    # shellcheck disable=SC1091
    . "$1/installer/lib/agents-docker.sh"
    # shellcheck disable=SC1091
    . "$1/installer/lib/client.sh"
    # shellcheck disable=SC1091
    . "$1/installer/lib/updater-service.sh"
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
    find_free_port "${JOURNAL_FIRST_PORT:-54700}" || fail "No free port from 54700 to 54799: name one with APP_PORT=<port>."
}

# The installation goes into a folder named by its whole path.
absolute_folder() {
    case "$1" in
        /*) echo "$1" ;;
        *) echo "$PWD/$1" ;;
    esac
}

check_port() {
    is_port_number "$1" || fail "$1 is no port number: name one from 1 to 65535."
    ! is_port_taken "$1" || fail "Port $1 is taken: name another with APP_PORT=<port>."
}

# An installation already in the folder is removed, with its containers and volumes, only when JOURNAL_REPLACE=yes.
offer_replacement() {
    [ -e "$1" ] || [ -L "$1" ] || return 0
    ! replace_confirmed_journal "$1" || return 0
    [ "${JOURNAL_REPLACE:-}" = yes ] || fail "$1 exists already. Name another folder with JOURNAL_FOLDER=<folder>, or replace it, with its containers and volumes, with JOURNAL_REPLACE=yes."
    [ ! -L "$1" ] || fail "$1 is a link: name a real folder."
    holds_journal "$1" || fail "$1 is not a journal this installer made, so it is left as it is: name another folder."
    confirm_storage_loss "$1"
    [ ! -f "$1/compose.yaml" ] || (cd "$1" && docker compose down --volumes --remove-orphans)
    rm -rf "$1"
}

# What agents made lies in the installation's agent volume and in its projects folder; losing it takes a second yes.
confirm_storage_loss() {
    local storage answer
    storage=$(list_agent_storage "$1")
    [ -n "$storage" ] || return 0
    printf '%s\n' "Replacing $1 deletes everything agents made there, also work that was never pushed or backed up:" "$storage" >&2
    [ "${JOURNAL_REPLACE_STORAGE:-}" != yes ] || return 0
    (: </dev/tty) 2>/dev/null || fail "Nothing was changed. Delete it too with JOURNAL_REPLACE_STORAGE=yes."
    printf 'Delete all of it? Type yes: ' >/dev/tty
    read -r answer </dev/tty || answer=
    [ "$answer" = yes ] || fail "Nothing was changed."
}

place_release() {
    mkdir -p "$(dirname "$2")"
    mkdir -m 700 "$2"
    cp -R "$1/." "$2"
}

# Prepares the folder, downloads, installs and sets up the database, saying each step as it begins. The steps work with
# main's values: the release, the folder, the port, the branch and the commit.
run_install_steps() {
    report_step preparing "Preparing"
    prepare_folder
    report_step downloading "Downloading"
    download_services
    report_step installing "Installing"
    start_services
    finish_install
    report_step database "Setting up the database"
    migrate_database
    wait_for_install "http://127.0.0.1:$(read_setting APP_PORT)"
    report_step finished ""
}

# Copies the release into the folder and writes its settings, once: a try again finds them and goes on in the folder.
prepare_folder() {
    if [ ! -f "$folder/.env" ]; then
        place_release "$private/release" "$folder"
        cd "$folder" || fail "The folder $folder could not be opened."
        write_environment "$folder" "$port"
        name_agent_profile
        remember_release "$repository" "$branch"
        write_credentials_key
    fi
    cd "$folder" || fail "The folder $folder could not be opened."
}

# Writes the installed commit and sets up the journal command and the updater; what could not be set up is kept for the
# last lines.
finish_install() {
    keep_installed_docker
    write_installed_commit "$commit"
    install_client "$private/release" "$commit" "$repository" "$branch" ||
        keep_warning "The journal command could not be installed on this machine; linking a folder installs it."
    keep_client_jq "$tools" || keep_warning "The jq this installer brought could not be kept for the journal command."
    install_updater "$folder" ||
        keep_warning "The journal cannot update itself on this machine yet: run ./update.sh in $folder to update."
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
    prepare_backups_folder || fail "The backups folder could not be made: check that you may write in this folder."
    report_while fetch_images || fail "The download did not finish: press D to see why."
}

# The journal starts in steps: its database until it is healthy, then the rest.
start_services() {
    docker compose up -d --wait postgres || fail "The database did not start: read why with docker compose logs postgres."
    docker compose up -d --no-build || fail "The journal did not start: read why with docker compose logs."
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
    docker compose exec -T app php artisan migrate --force || fail "The database could not be prepared: read why with docker compose logs app."
}

wait_for_install() {
    wait_for_up "$1" 600 || fail "The journal does not answer at $1 yet: read why with docker compose logs."
}

print_address() {
    echo
    echo "Agent Journal is running at $1"
    remote_reach_line "$1"
    echo "Open $1/setup to make the first user."
    echo "The folder is $2."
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
