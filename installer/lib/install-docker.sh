# Offers Docker when it is missing or not running, before the installer looks at this machine: after the user agrees it
# installs Docker Desktop on a Mac and Docker's own packages on Ubuntu, Debian, Fedora, RHEL and CentOS; elsewhere it
# starts Docker or shows how to get it.
# Sourced by install.sh through libraries.sh.

WINDOWS_DOCKER_DESKTOP="/mnt/c/Program Files/Docker/Docker/Docker Desktop.exe"
MAC_DOCKER_DOWNLOAD="${JOURNAL_DOCKER_DOWNLOAD:-https://desktop.docker.com/mac/main}"
MAC_DOCKER_COMMANDS="/Applications/Docker.app/Contents/Resources/bin"
LINUX_DOCKER_PACKAGES="https://download.docker.com/linux"

# Ends at once when Docker answers; otherwise offers to start or install it, and ends with 1 when the user stops.
offer_docker() {
    local release=$1 system
    system=$(find_docker_system)
    if is_docker_running; then
        is_compose_available && return 0
        offer_compose_install "$release" "$system"
        return
    fi
    if is_docker_access_refused; then
        show_docker_access_guide "$release"
    elif is_docker_installed "$system"; then
        offer_docker_start "$release" "$system"
    else
        offer_docker_install "$release" "$system"
    fi
}

is_compose_available() {
    env PATH="$PATH:$MAC_DOCKER_COMMANDS" docker compose version --short > /dev/null 2>&1
}

# Docker runs without Compose: on Linux Compose is installed from Docker's package source under a waiting screen; a Mac
# gets the guide, as Docker Desktop brings Compose with it.
offer_compose_install() {
    local release=$1 system=$2 distribution folder
    case "$system" in
        apt | dnf) ;;
        *)
            show_docker_guide "$release" "$system"
            return
            ;;
    esac
    distribution=$(linux_distribution "$system")
    folder=$(print_docker_work_folder) || return 1
    gain_admin_rights "$release" "$(print_text docker.compose_question)" "$(print_text docker.needed)" \
        "$(print_text docker.compose_accept)" ||
        return 1
    remember_installed_docker "$system-compose"
    run_while_waiting "$release" "$folder/compose.json" "$(print_text docker.compose_title)" \
        "$(print_text docker.compose_text)" "$(print_text docker.installing)" \
        set_up_compose "$system" "$distribution" "$folder/compose.log" ||
        fail "$(print_text docker.compose_failed reason "$(last_lines_of "$folder/compose.log")")"
}

# Adds Docker's package source and installs Compose from it, writing what they print to the log.
set_up_compose() {
    {
        "add_$1_docker_source" "$2" &&
            "install_$1_compose_package"
    } > "$3" 2>&1
}

install_apt_compose_package() {
    as_admin apt-get install -y docker-compose-plugin
}

install_dnf_compose_package() {
    as_admin dnf install -y docker-compose-plugin
}

is_docker_running() {
    env PATH="$PATH:$MAC_DOCKER_COMMANDS" docker info --format '{{.ServerVersion}}' > /dev/null 2>&1
}

# A running engine that refuses this user, who is not in its group yet.
is_docker_access_refused() {
    docker info 2>&1 | grep -qi 'permission denied'
}

# mac, wsl for Linux inside Windows, apt for Ubuntu and Debian, dnf for Fedora, RHEL and CentOS, or other.
find_docker_system() {
    if [ "$(uname -s)" = Darwin ]; then
        printf 'mac\n'
    elif grep -qi microsoft /proc/version 2> /dev/null; then
        printf 'wsl\n'
    elif [ -n "$(linux_distribution apt)" ]; then
        printf 'apt\n'
    elif [ -n "$(linux_distribution dnf)" ]; then
        printf 'dnf\n'
    else
        printf 'other\n'
    fi
}

# The name Docker's package source uses for this system, among those the given package manager serves, or nothing.
linux_distribution() (
    [ -r /etc/os-release ] || exit 0
    . /etc/os-release
    for name in ${ID:-} ${ID_LIKE:-}; do
        case "$1:$name" in
            apt:ubuntu | apt:debian | dnf:fedora | dnf:rhel | dnf:centos) printf '%s\n' "$name"; exit 0 ;;
        esac
    done
)

# The release name of an Ubuntu or Debian system, as Docker's package source names it.
linux_codename() (
    . /etc/os-release
    if [ "$1" = ubuntu ]; then printf '%s\n' "${UBUNTU_CODENAME:-${VERSION_CODENAME:-}}"; else printf '%s\n' "${VERSION_CODENAME:-}"; fi
)

is_docker_installed() {
    command -v docker > /dev/null 2>&1 && return 0
    case "$1" in
        mac) [ -d /Applications/Docker.app ] || [ -d /Applications/OrbStack.app ] ;;
        wsl) [ -f "$WINDOWS_DOCKER_DESKTOP" ] ;;
        *) return 1 ;;
    esac
}

# A Mac and the Linux systems Docker packages for install Docker here; every other system gets the guide for it.
offer_docker_install() {
    local release=$1 system=$2
    case "$system" in
        mac | apt | dnf) ;;
        *)
            show_docker_guide "$release" "$system"
            return
            ;;
    esac
    run_screen_alone "$release/installer/menus/install-docker.json"
}

# Installs Docker the way the system takes it: Docker Desktop on a Mac, Docker Engine on Linux; ends with 3 on Back at
# the password question, so the offer shows again.
install_docker_for_system() {
    case "$2" in
        mac) install_docker_desktop "$1" ;;
        *) install_docker_engine "$1" "$2" ;;
    esac
}

# Asks before the step that needs the password, downloads Docker Desktop, checks it, runs its own installer and starts it.
install_docker_desktop() {
    local release=$1 folder download
    folder=$(print_docker_work_folder) || return 1
    gain_admin_rights "$release" "$(print_text docker.desktop_question)" "$(print_text docker.desktop_gets)" \
        "$(print_text docker.install_accept)" ||
        return 3
    remember_installed_docker mac
    download="$folder/download"
    mkdir -p "$download" || return 1
    run_while_waiting "$release" "$folder/desktop.json" "$(print_text docker.desktop_title)" \
        "$(print_text docker.desktop_text)" \
        "$(print_text docker.installing)" set_up_docker_desktop "$download" "$folder/desktop.log" ||
        fail "$(print_text docker.desktop_failed reason "$(last_lines_of "$folder/desktop.log")")"
    rm -rf -- "$download"
    start_docker mac
    wait_for_docker "$release" mac
}

# Installs Docker Engine with Compose from Docker's own package source and starts it, under one waiting screen.
install_docker_engine() {
    local release=$1 system=$2 distribution folder
    distribution=$(linux_distribution "$system")
    folder=$(print_docker_work_folder) || return 1
    gain_admin_rights "$release" "$(print_text docker.engine_question)" "$(print_text docker.needed)" \
        "$(print_text docker.install_accept)" ||
        return 3
    remember_installed_docker "$system"
    run_while_waiting "$release" "$folder/engine.json" "$(print_text docker.engine_title)" \
        "$(print_text docker.engine_text)" \
        "$(print_text docker.installing)" set_up_docker_engine "$system" "$distribution" "$folder/engine.log" ||
        fail "$(print_text docker.engine_failed reason "$(last_lines_of "$folder/engine.log")")"
    is_docker_access_refused && {
        show_docker_access_guide "$release"
        return
    }
    wait_for_docker "$release" "$system"
}

# Downloads Docker Desktop, checks it against Docker's checksum and runs its own installer, writing what they print to
# the log; the password was asked for before, so sudo does not ask again.
set_up_docker_desktop() {
    {
        download_docker_desktop "$1" &&
            verify_docker_desktop "$1" &&
            run_docker_desktop_installer "$1"
    } > "$2" 2>&1
}

# What this run installs of Docker, kept until the install is done, so quitting before then removes it again; what
# was there before the run is never kept, so it is never removed.
remember_installed_docker() {
    ! is_docker_present "$1" || return 0
    mkdir -p "$INSTALL_WORK" && printf '%s\n' "$1" > "$INSTALL_WORK/docker-installed"
}

# Whether the Docker the run is about to install is on the machine already.
is_docker_present() {
    case "$1" in
        mac) [ -e /Applications/Docker.app ] ;;
        apt) dpkg -s docker-ce > /dev/null 2>&1 ;;
        dnf) rpm -q docker-ce > /dev/null 2>&1 ;;
        apt-compose) dpkg -s docker-compose-plugin > /dev/null 2>&1 ;;
        dnf-compose) rpm -q docker-compose-plugin > /dev/null 2>&1 ;;
        *) return 1 ;;
    esac
}

# The install is done, so the Docker it installed stays.
keep_installed_docker() {
    rm -f -- "$INSTALL_WORK/docker-installed"
}

# Removes the Docker this run installed when it stops before the install is done, with the rights it was given; when
# they are no longer there, it says which command removes it. A Docker that was there before is never touched, and
# Docker's data folders stay, as a Docker of an earlier time may have left its images and volumes there.
remove_installed_docker() {
    local installed
    installed=$(cat "$INSTALL_WORK/docker-installed" 2> /dev/null) || return 0
    keep_installed_docker
    if [ "$(id -u)" -ne 0 ] && ! sudo -n true 2> /dev/null; then
        print_text docker.removal_kept command "$(print_docker_removal "$installed")"
        return 0
    fi
    print_text docker.removing
    "remove_$(printf '%s' "$installed" | tr '-' '_')_docker" > "$INSTALL_WORK/removal.log" 2>&1 ||
        print_text docker.removal_failed reason "$(last_lines_of "$INSTALL_WORK/removal.log")"
}

# The command that removes what this run installed of Docker, for a user to run.
print_docker_removal() {
    case "$1" in
        apt) print_text docker.removal_apt ;;
        dnf) print_text docker.removal_dnf ;;
        apt-compose) print_text docker.removal_apt_compose ;;
        dnf-compose) print_text docker.removal_dnf_compose ;;
        *) print_text docker.desktop_uninstaller ;;
    esac
}

# The last lines of a log, on one line, for a message that has to say why something failed.
last_lines_of() {
    tail -n 3 "$1" 2> /dev/null | tr '\n' ' '
}

# Adds Docker's package source, installs its packages and starts Docker, writing what they print to the log.
set_up_docker_engine() {
    {
        "add_$1_docker_source" "$2" &&
            "install_$1_docker_packages" &&
            as_admin systemctl enable --now docker
    } > "$3" 2>&1
}

# Gets administrator rights for the steps ahead and keeps them, so no later step asks again: root has them, and a
# remembered sudo needs nothing; otherwise the user agrees on a screen and types the password for sudo. Ends with 1
# when the user refuses: gain_admin_rights <release> <question> <what it gets> <accept> [refuse]
gain_admin_rights() {
    [ "$(id -u)" -eq 0 ] && return 0
    command -v sudo > /dev/null 2>&1 ||
        fail "$(print_text docker.no_sudo)"
    if ! sudo -n true 2> /dev/null; then
        confirm_permission "$@" || return 1
        sudo -v < /dev/tty || fail "$(print_text docker.password_refused)"
    fi
    keep_admin_rights "$$" > /dev/null 2>&1 &
}

# Keeps the rights the user gave while the installer, a process number, runs: building and downloading outlast a
# password's time.
keep_admin_rights() {
    while kill -0 "$1" 2> /dev/null && sudo -n -v 2> /dev/null; do
        sleep 30
    done
}

# Asks before a step that takes administrator rights; refusing ends with 1.
confirm_permission() {
    local folder values refuse=${5:-}
    [ -n "$refuse" ] || refuse=$(print_text docker.back)
    folder=$(print_docker_work_folder) || return 1
    values=$(write_docker_values "$folder/permission.json" question "$2" permission_step "$3" accept "$4" \
        refuse "$refuse")
    run_screen_alone "$1/installer/menus/install-permission.json" "$values"
}

add_apt_docker_source() {
    local distribution=$1 address codename architecture
    address="$LINUX_DOCKER_PACKAGES/$distribution"
    codename=$(linux_codename "$distribution")
    architecture=$(dpkg --print-architecture)
    as_admin install -m 0755 -d /etc/apt/keyrings &&
        as_admin curl -q -fsSL -o /etc/apt/keyrings/docker.asc "$address/gpg" &&
        as_admin chmod a+r /etc/apt/keyrings/docker.asc &&
        printf 'deb [arch=%s signed-by=/etc/apt/keyrings/docker.asc] %s %s stable\n' "$architecture" "$address" "$codename" |
        as_admin tee /etc/apt/sources.list.d/docker.list > /dev/null &&
        as_admin apt-get update
}

install_apt_docker_packages() {
    as_admin apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
}

add_dnf_docker_source() {
    as_admin curl -q -fsSL -o /etc/yum.repos.d/docker-ce.repo "$LINUX_DOCKER_PACKAGES/$1/docker-ce.repo"
}

install_dnf_docker_packages() {
    as_admin dnf install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
}

# A running engine that refuses the user is opened to them by its group, which takes a new login to count, so the install
# stops after the screen.
show_docker_access_guide() {
    local folder values
    folder=$(print_docker_work_folder) || return 1
    values=$(write_docker_values "$folder/access.json" access_command "sudo usermod -aG docker $(id -un)" \
        access_address "https://docs.docker.com/engine/install/linux-postinstall/")
    run_screen_alone "$1/installer/menus/docker-access.json" "$values"
    fail "$(print_text docker.access_refused user "$(id -un)")"
}

# The folder of the Docker steps' screens, logs and downloads: inside the installer's temporary folder, so nothing of it
# stays after the run, also when it fails.
print_docker_work_folder() {
    local folder
    folder="${INSTALL_WORK:-$(dirname "$(print_location_file)")}/docker"
    mkdir -p "$folder" && chmod 700 "$folder" && printf '%s\n' "$folder"
}

# The PATH with Docker Desktop's own commands at its end, so every check and Compose call finds the same docker.
print_docker_path() {
    printf '%s:%s\n' "$PATH" "$MAC_DOCKER_COMMANDS"
}

# Docker builds Docker Desktop for each processor.
mac_processor() {
    case "$(uname -m)" in
        arm64) printf 'arm64\n' ;;
        *) printf 'amd64\n' ;;
    esac
}

download_docker_desktop() {
    local address
    address="$MAC_DOCKER_DOWNLOAD/$(mac_processor)"
    curl -q -fsSL --retry 2 -o "$1/checksums.txt" "$address/checksums.txt" &&
        curl -q -fsSL --retry 2 -o "$1/Docker.dmg" "$address/Docker.dmg"
}

verify_docker_desktop() {
    local expected found
    expected=$(read_listed_digest < "$1/checksums.txt")
    found=$(shasum -a 256 "$1/Docker.dmg")
    [ -n "$expected" ] && [ "$expected" = "${found%% *}" ]
}

# The digest the list read from standard input gives Docker.dmg.
read_listed_digest() {
    local digest name rest
    while read -r digest name rest || [ -n "$digest" ]; do
        case $name in
            '*Docker.dmg' | Docker.dmg)
                printf '%s\n' "$digest"
                return 0
                ;;
        esac
    done
}

# Docker's own installer copies Docker Desktop into Applications; its licence is accepted by the user at its first start.
run_docker_desktop_installer() {
    local folder=$1 mount status=0
    mount="$folder/volume"
    mkdir -p "$mount"
    hdiutil attach -nobrowse -readonly -mountpoint "$mount" "$folder/Docker.dmg" > /dev/null || return 1
    # shellcheck disable=SC2064
    trap "hdiutil detach '$mount' > /dev/null 2>&1" INT TERM HUP
    sudo "$mount/Docker.app/Contents/MacOS/install" || status=$?
    hdiutil detach "$mount" > /dev/null 2>&1 || :
    trap - INT TERM HUP
    return "$status"
}

offer_docker_start() {
    local release=$1 system=$2 folder values
    folder=$(print_docker_work_folder) || return 1
    values=$(write_docker_values "$folder/start.json" start_text "$(print_docker_start_text "$system")")
    run_screen_alone "$release/installer/menus/start-docker.json" "$values" || return 1
    case "$system" in
        mac | wsl) start_docker "$system" ;;
        *)
            gain_admin_rights "$release" "$(print_text docker.service_question)" "$(print_text docker.needed)" \
                "$(print_text docker.start_accept)" || return 1
            as_admin systemctl start docker || fail "$(print_text docker.unstarted)"
            ;;
    esac
    if is_docker_access_refused; then
        show_docker_access_guide "$release"
        return
    fi
    wait_for_docker "$release" "$system"
}

print_docker_start_text() {
    if [ "$1" = wsl ] && ! command -v docker > /dev/null 2>&1; then
        print_text docker.wsl_unreached
    else
        print_text docker.not_running
    fi
}

start_docker() {
    case "$1" in
        mac) open -a Docker 2> /dev/null || start_orbstack ;;
        wsl) "$WINDOWS_DOCKER_DESKTOP" > /dev/null 2>&1 & ;;
    esac
}

# Opens OrbStack from the desktop so it runs at the user's priority.
start_orbstack() {
    open -a OrbStack
}

# The waiting screen goes on by itself once Docker answers; Esc stops waiting.
wait_for_docker() {
    local release=$1 system=$2 folder
    folder=$(print_docker_work_folder) || return 1
    run_while_waiting "$release" "$folder/wait.json" "$(print_text docker.wait_title)" "$(print_docker_wait_text "$system")" \
        "$(print_text docker.wait_doing)" wait_until_docker_runs
}

print_docker_wait_text() {
    case "$1" in
        mac) print_text docker.starting_mac ;;
        wsl) print_text docker.starting_wsl ;;
        apt | dnf) print_text docker.starting_linux ;;
        *) print_text docker.start_it ;;
    esac
}

wait_until_docker_runs() {
    until is_docker_running; do
        sleep 2
    done
}

# Shows the guide until Docker is there: Go on waits for an installed Docker to answer, and shows the guide again, saying
# so, while Docker is not installed yet.
show_docker_guide() {
    local release=$1 system=$2 folder notice=""
    folder=$(print_docker_work_folder) || return 1
    show_guide_once "$release" "$folder" "$system" "" || return 1
    notice="$(print_text docker.not_installed_yet) "
    until is_docker_installed "$system"; do
        show_guide_once "$release" "$folder" "$system" "$notice" || return 1
    done
    is_docker_running || wait_for_docker "$release" "$system"
}

# Shows the guide for the system with the notice before its text; ends with 1 when the user closes it.
show_guide_once() {
    local values
    values=$(write_guide_values "$2/guide.json" "$3" "$4")
    run_screen_alone "$1/installer/menus/install-guide.json" "$values"
}

# Writes the guide's values for the system, its text after the notice, which is empty the first time.
write_guide_values() {
    case "$2" in
        mac) write_docker_values "$1" guide_title "$(print_text docker.guide_title)" \
            guide_text "$3$(print_text docker.guide_mac)" \
            guide_address "https://docs.docker.com/desktop/" guide_then "$(print_text docker.guide_then)" ;;
        wsl) write_docker_values "$1" guide_title "$(print_text docker.guide_title)" \
            guide_text "$3$(print_text docker.guide_wsl)" \
            guide_address "https://docs.docker.com/desktop/features/wsl/" guide_then "$(print_text docker.guide_then)" ;;
        *) write_docker_values "$1" guide_title "$(print_text docker.guide_title)" \
            guide_text "$3$(print_text docker.guide_linux)" \
            guide_address "https://docs.docker.com/engine/install/" guide_then "$(print_text docker.guide_then)" ;;
    esac
}

# Writes the given names and values as the screen's values file, and prints its path.
write_docker_values() {
    local file=$1
    shift
    HOME=/dev/null jq -n --args '$ARGS.positional as $words
        | [range(0; $words | length; 2) as $at | {key: $words[$at], value: $words[$at + 1]}] | from_entries' "$@" > "$file" &&
        printf '%s\n' "$file"
}

# Runs a step beside the waiting screen, which goes on by itself when the step ends; Esc stops the step.
run_while_waiting() {
    local release=$1 values=$2 worker status=0
    write_docker_values "$values" wait_title "$3" wait_text "$4" wait_doing "$5" > /dev/null || return 1
    shift 5
    ("$@"; mark_waiting_finished "$values") &
    worker=$!
    # Esc stops the install, which is no failure: what the step installed is removed on the way out.
    if ! run_one_screen "$release/installer/menus/wait-for-docker.json" "$values" < /dev/tty > /dev/null 2> /dev/tty; then
        kill "$worker" 2> /dev/null
        quit_install
    fi
    wait "$worker" || status=$?
    [ "$(HOME=/dev/null jq -r '.status // 0' "$values")" -eq 0 ] || status=1
    return "$status"
}

# The step's status is kept beside finished, so a failed download is told apart from a finished one.
mark_waiting_finished() {
    local status=$? found
    found=$(HOME=/dev/null jq -c --argjson status "$status" '. + {finished: "yes", status: $status}' "$1")
    write_findings "$1" "$found"
}

