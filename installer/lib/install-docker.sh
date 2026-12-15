# Offers Docker when it is missing or not running, before the installer looks at this machine: after the user agrees it
# installs Docker Desktop on a Mac and Docker's own packages on Ubuntu, Debian, Fedora, RHEL and CentOS; elsewhere it
# starts Docker or shows how to get it.
# Sourced by install.sh after install-menu.sh.

WINDOWS_DOCKER_DESKTOP="/mnt/c/Program Files/Docker/Docker/Docker Desktop.exe"
MAC_DOCKER_DOWNLOAD="${JOURNAL_DOCKER_DOWNLOAD:-https://desktop.docker.com/mac/main}"
MAC_DOCKER_COMMANDS="/Applications/Docker.app/Contents/Resources/bin"
LINUX_DOCKER_PACKAGES="https://download.docker.com/linux"

# Ends at once when Docker answers; otherwise offers to start or install it, and ends with 1 when the user stops.
offer_docker() {
    local release=$1 system
    system=$(docker_system)
    if docker_answers; then
        compose_answers && return 0
        offer_compose_install "$release" "$system"
        return
    fi
    if docker_refuses_user; then
        show_docker_access_guide "$release"
    elif docker_installed "$system"; then
        offer_docker_start "$release" "$system"
    else
        offer_docker_install "$release" "$system"
    fi
}

compose_answers() {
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
    folder=$(docker_work_folder) || return 1
    gain_admin_rights "$release" "Installing Docker Compose needs your password." ||
        return 1
    remember_installed_docker "$system-compose"
    run_while_waiting "$release" "$folder/compose.json" "Installing Docker Compose" \
        "Installing Docker Compose from Docker's package repository." "Installing" \
        set_up_compose "$system" "$distribution" "$folder/compose.log" ||
        fail "Docker Compose could not be installed: $(last_lines_of "$folder/compose.log")"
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

docker_answers() {
    env PATH="$PATH:$MAC_DOCKER_COMMANDS" docker info --format '{{.ServerVersion}}' > /dev/null 2>&1
}

# A running engine that refuses this user, who is not in its group yet.
docker_refuses_user() {
    docker info 2>&1 | grep -qi 'permission denied'
}

# mac, wsl for Linux inside Windows, apt for Ubuntu and Debian, dnf for Fedora, RHEL and CentOS, or other.
docker_system() {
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

docker_installed() {
    command -v docker > /dev/null 2>&1 && return 0
    case "$1" in
        mac) [ -d /Applications/Docker.app ] || [ -d /Applications/OrbStack.app ] ;;
        wsl) [ -f "$WINDOWS_DOCKER_DESKTOP" ] ;;
        *) return 1 ;;
    esac
}

# A Mac and the Linux systems Docker packages for install Docker here; every other system gets the guide for it.
offer_docker_install() {
    local release=$1 system=$2 choice status
    case "$system" in
        mac | apt | dnf) ;;
        *)
            show_docker_guide "$release" "$system"
            return
            ;;
    esac
    while :; do
        choice=$(screen_choice "$release/installer/menus/install-docker.json") || return 1
        [ "$choice" = install ] || {
            show_docker_guide "$release" "$system"
            return
        }
        status=0
        case "$system" in
            mac) install_docker_desktop "$release" || status=$? ;;
            *) install_docker_engine "$release" "$system" || status=$? ;;
        esac
        # Back on the password question returns to the first question.
        [ "$status" -eq 3 ] || return "$status"
    done
}

# Asks before the step that needs the password, downloads Docker Desktop, checks it, runs its own installer and starts it.
install_docker_desktop() {
    local release=$1 folder download
    folder=$(docker_work_folder) || return 1
    gain_admin_rights "$release" \
        "Installing Docker Desktop needs your password." ||
        return 3
    remember_installed_docker mac
    download="$folder/download"
    mkdir -p "$download" || return 1
    run_while_waiting "$release" "$folder/desktop.json" "Installing Docker Desktop" \
        "Downloading Docker Desktop (about 600 MB) and installing it in Applications." \
        "Installing" set_up_docker_desktop "$download" "$folder/desktop.log" ||
        fail "Docker Desktop was not installed: $(last_lines_of "$folder/desktop.log")"
    rm -rf -- "$download"
    start_docker mac
    wait_for_docker "$release" mac
}

# Installs Docker Engine with Compose from Docker's own package source and starts it, under one waiting screen.
install_docker_engine() {
    local release=$1 system=$2 distribution folder
    distribution=$(linux_distribution "$system")
    folder=$(docker_work_folder) || return 1
    gain_admin_rights "$release" "Installing Docker needs your password." ||
        return 3
    remember_installed_docker "$system"
    run_while_waiting "$release" "$folder/engine.json" "Installing Docker" \
        "Installing Docker Engine and Docker Compose from Docker's package repository." \
        "Installing" set_up_docker_engine "$system" "$distribution" "$folder/engine.log" ||
        fail "Docker could not be installed: $(last_lines_of "$folder/engine.log")"
    docker_refuses_user && {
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
            check_docker_desktop "$1" &&
            run_docker_desktop_installer "$1"
    } > "$2" 2>&1
}

# What this run installs of Docker, kept until the install is done, so quitting before then removes it again.
remember_installed_docker() {
    mkdir -p "$INSTALL_WORK" && printf '%s\n' "$1" > "$INSTALL_WORK/docker-installed"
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
        printf 'The installer installed Docker, which stays: remove it with %s\n' "$(docker_removal_command "$installed")"
        return 0
    fi
    printf 'Removing the Docker the installer installed.\n'
    "remove_$(printf '%s' "$installed" | tr '-' '_')_docker" > "$INSTALL_WORK/removal.log" 2>&1 ||
        printf 'Docker could not be removed: %s\n' "$(last_lines_of "$INSTALL_WORK/removal.log")"
}

remove_apt_docker() {
    as_admin apt-get purge -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin \
        docker-ce-rootless-extras &&
        remove_docker_files /etc/apt/sources.list.d/docker.list /etc/apt/keyrings/docker.asc
}

remove_dnf_docker() {
    as_admin dnf remove -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin \
        docker-ce-rootless-extras &&
        remove_docker_files /etc/yum.repos.d/docker-ce.repo
}

remove_apt_compose_docker() {
    as_admin apt-get purge -y docker-compose-plugin
}

remove_dnf_compose_docker() {
    as_admin dnf remove -y docker-compose-plugin
}

remove_mac_docker() {
    [ ! -x /Applications/Docker.app/Contents/MacOS/uninstall ] || as_admin /Applications/Docker.app/Contents/MacOS/uninstall
    remove_docker_files /Applications/Docker.app
}

remove_docker_files() {
    as_admin rm -rf -- "$@"
}

# The command that removes what this run installed of Docker, for a person to run.
docker_removal_command() {
    case "$1" in
        apt) printf 'sudo apt-get purge docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin\n' ;;
        dnf) printf 'sudo dnf remove docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin\n' ;;
        apt-compose) printf 'sudo apt-get purge docker-compose-plugin\n' ;;
        dnf-compose) printf 'sudo dnf remove docker-compose-plugin\n' ;;
        *) printf 'Docker Desktop'"'"'s own uninstaller\n' ;;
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

# Gets administrator rights for the steps ahead: root has them, and a remembered sudo needs nothing; otherwise the user
# is asked once, then types the password for sudo, which keeps it for the steps.
gain_admin_rights() {
    [ "$(id -u)" -eq 0 ] && return 0
    command -v sudo > /dev/null 2>&1 ||
        fail "This step needs administrator rights and this machine has no sudo: run the install line as root."
    sudo -n true 2> /dev/null && return 0
    ask_permission "$1" "$2" || return 1
    sudo -v < /dev/tty || fail "The password was not accepted, so nothing was changed: run the install line again to try once more."
}

# Asks before a step that needs the user's password; Back, the first choice, ends with 1.
ask_permission() {
    local folder values choice
    folder=$(docker_work_folder) || return 1
    values=$(docker_values "$folder/permission.json" permission_step "$2")
    choice=$(screen_choice "$1/installer/menus/install-permission.json" "$values") || return 1
    [ "$choice" = continue ]
}

# Runs a command with administrator rights: as it is for root, through sudo, which asks for the password, otherwise.
as_admin() {
    if [ "$(id -u)" -eq 0 ]; then
        "$@"
    else
        sudo "$@"
    fi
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

# A running engine that refuses the user is opened to them by its group, which takes a new login to count.
show_docker_access_guide() {
    local folder values choice
    folder=$(docker_work_folder) || return 1
    values=$(docker_values "$folder/access.json" guide_title "Docker does not let you in yet" \
        guide_text "Docker is installed, but your user is not in its group. Add it with: sudo usermod -aG docker $(id -un). Then log out and in again, and run the install line once more." \
        guide_address "https://docs.docker.com/engine/install/linux-postinstall/")
    choice=$(screen_choice "$1/installer/menus/install-guide.json" "$values") || choice=
    [ "$choice" = go_on ] && docker_answers && return 0
    fail "Docker is installed, but it does not let $(id -un) in yet: run sudo usermod -aG docker $(id -un), log out and in again, then run the install line once more."
}

# The folder of the Docker steps' screens, logs and downloads: inside the installer's temporary folder, so nothing of it
# stays after the run, also when it fails.
docker_work_folder() {
    local folder
    folder="${INSTALL_WORK:-$(dirname "$(install_place_file)")}/docker"
    mkdir -p "$folder" && chmod 700 "$folder" && printf '%s\n' "$folder"
}

# The PATH with Docker Desktop's own commands at its end, so every check and Compose call finds the same docker.
docker_search_path() {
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

check_docker_desktop() {
    local expected found
    expected=$(awk '$2 == "*Docker.dmg" || $2 == "Docker.dmg" { print $1; exit }' "$1/checksums.txt")
    found=$(shasum -a 256 "$1/Docker.dmg" | awk '{ print $1 }')
    [ -n "$expected" ] && [ "$expected" = "$found" ]
}

# Docker's own installer copies Docker Desktop into Applications; its licence is accepted by the user at its first start.
run_docker_desktop_installer() {
    local folder=$1 mount status=0
    mount="$folder/volume"
    mkdir -p "$mount"
    hdiutil attach -nobrowse -readonly -mountpoint "$mount" "$folder/Docker.dmg" > /dev/null || return 1
    # shellcheck disable=SC2064
    trap "hdiutil detach '$mount' > /dev/null 2>&1" INT TERM HUP
    printf 'Your Mac asks for your password to copy Docker Desktop into Applications.\n'
    sudo "$mount/Docker.app/Contents/MacOS/install" || status=$?
    hdiutil detach "$mount" > /dev/null 2>&1 || :
    trap - INT TERM HUP
    return "$status"
}

offer_docker_start() {
    local release=$1 system=$2 folder values choice
    folder=$(docker_work_folder) || return 1
    values=$(docker_values "$folder/start.json" start_text "$(docker_start_text "$system")")
    choice=$(screen_choice "$release/installer/menus/start-docker.json" "$values") || return 1
    [ "$choice" = start ] || return 1
    case "$system" in
        mac | wsl) start_docker "$system" ;;
        *)
            gain_admin_rights "$release" "Docker's service is started, which needs your password." || return 1
            as_admin systemctl start docker || fail "Docker did not start: read why with systemctl status docker."
            ;;
    esac
    if docker_refuses_user; then
        show_docker_access_guide "$release"
        return
    fi
    wait_for_docker "$release" "$system"
}

docker_start_text() {
    if [ "$1" = wsl ] && ! command -v docker > /dev/null 2>&1; then
        printf 'Docker Desktop is on Windows but does not reach this Linux yet. Start it, then switch this Linux on under Settings, Resources, WSL integration.\n'
    else
        printf 'Docker is installed but not running.\n'
    fi
}

start_docker() {
    case "$1" in
        mac) open -a Docker 2> /dev/null || start_orbstack ;;
        wsl) "$WINDOWS_DOCKER_DESKTOP" > /dev/null 2>&1 & ;;
    esac
}

# OrbStack, another Docker app for a Mac, starts its engine with its own command.
start_orbstack() {
    open -a OrbStack || return 1
    env PATH="$PATH:$HOME/.orbstack/bin" orbctl start > /dev/null 2>&1 &
}

# The waiting screen goes on by itself once Docker answers; Esc stops waiting.
wait_for_docker() {
    local release=$1 system=$2 folder
    folder=$(docker_work_folder) || return 1
    run_while_waiting "$release" "$folder/wait.json" "Waiting for Docker" "$(docker_wait_text "$system")" \
        "Waiting for Docker to answer" wait_until_docker_answers
}

docker_wait_text() {
    case "$1" in
        mac) printf 'Docker is starting. If Docker asks you to accept its terms, accept them in its window.\n' ;;
        wsl) printf 'Docker Desktop is starting on Windows. Turn on this Linux under Settings, Resources, WSL integration.\n' ;;
        apt | dnf) printf 'Docker is starting.\n' ;;
        *) printf 'Start Docker to continue.\n' ;;
    esac
}

wait_until_docker_answers() {
    until docker_answers; do
        sleep 2
    done
}

show_docker_guide() {
    local release=$1 system=$2 folder values choice
    folder=$(docker_work_folder) || return 1
    values=$(docker_guide_values "$folder/guide.json" "$system")
    choice=$(screen_choice "$release/installer/menus/install-guide.json" "$values") || return 1
    [ "$choice" = go_on ] || return 1
    docker_answers || wait_for_docker "$release" "$system"
}

docker_guide_values() {
    case "$2" in
        mac) docker_values "$1" guide_title "Install Docker yourself" \
            guide_text "Download Docker Desktop for Mac and open it once." \
            guide_address "https://docs.docker.com/desktop/" ;;
        wsl) docker_values "$1" guide_title "Install Docker yourself" \
            guide_text "Install Docker Desktop on Windows, then switch this Linux on under Settings, Resources, WSL integration." \
            guide_address "https://docs.docker.com/desktop/features/wsl/" ;;
        *) docker_values "$1" guide_title "Install Docker yourself" \
            guide_text "Install Docker Engine with the Compose plugin for your system." \
            guide_address "https://docs.docker.com/engine/install/" ;;
    esac
}

# Writes the given names and values as the screen's values file, and prints its path.
docker_values() {
    local file=$1
    shift
    jq -n --args '$ARGS.positional as $words
        | [range(0; $words | length; 2) as $at | {key: $words[$at], value: $words[$at + 1]}] | from_entries' "$@" > "$file" &&
        printf '%s\n' "$file"
}

# Runs a step beside the waiting screen, which goes on by itself when the step ends; Esc stops the step.
run_while_waiting() {
    local release=$1 values=$2 worker status=0
    docker_values "$values" wait_title "$3" wait_text "$4" wait_doing "$5" > /dev/null || return 1
    shift 5
    ("$@"; mark_waiting_finished "$values") &
    worker=$!
    if ! screen_run "$release/installer/menus/wait-for-docker.json" "$values" < /dev/tty > /dev/null 2> /dev/tty; then
        kill "$worker" 2> /dev/null
        return 1
    fi
    wait "$worker" || status=$?
    [ "$(jq -r '.status // 0' "$values")" -eq 0 ] || status=1
    return "$status"
}

# The step's status is kept beside finished, so a failed download is told apart from a finished one.
mark_waiting_finished() {
    local status=$? found
    found=$(jq -c --argjson status "$status" '. + {finished: "yes", status: $status}' "$1")
    write_findings "$1" "$found"
}

# The key of the row the user chose on a screen; ends with 1 when the user pressed Esc.
screen_choice() {
    local answer
    answer=$(screen_run "$@" < /dev/tty 2> /dev/tty) || return 1
    printf '%s\n' "$answer" | jq -r '.key // ""'
}
