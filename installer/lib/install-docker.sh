# Offers Docker when it is missing or not running, before the installer looks at this machine: on a Mac it installs
# Docker Desktop from Docker's own download after the user agrees, elsewhere it starts Docker or shows how to get it.
# Sourced by install.sh after install-menu.sh.

WINDOWS_DOCKER_DESKTOP="/mnt/c/Program Files/Docker/Docker/Docker Desktop.exe"
MAC_DOCKER_DOWNLOAD="${JOURNAL_DOCKER_DOWNLOAD:-https://desktop.docker.com/mac/main}"
MAC_DOCKER_COMMANDS="/Applications/Docker.app/Contents/Resources/bin"

# Ends at once when Docker answers; otherwise offers to start or install it, and ends with 1 when the user stops.
offer_docker() {
    local release=$1 system
    docker_answers && return 0
    system=$(docker_system)
    if docker_installed "$system"; then
        offer_docker_start "$release" "$system"
    else
        offer_docker_install "$release" "$system"
    fi
}

docker_answers() {
    env PATH="$PATH:$MAC_DOCKER_COMMANDS" docker info --format '{{.ServerVersion}}' > /dev/null 2>&1
}

# mac, wsl for Linux inside Windows, or other.
docker_system() {
    if [ "$(uname -s)" = Darwin ]; then
        printf 'mac\n'
    elif grep -qi microsoft /proc/version 2> /dev/null; then
        printf 'wsl\n'
    else
        printf 'other\n'
    fi
}

docker_installed() {
    command -v docker > /dev/null 2>&1 && return 0
    case "$1" in
        mac) [ -d /Applications/Docker.app ] || [ -d /Applications/OrbStack.app ] ;;
        wsl) [ -f "$WINDOWS_DOCKER_DESKTOP" ] ;;
        *) return 1 ;;
    esac
}

# Only a Mac installs Docker here; every other system gets the guide for it.
offer_docker_install() {
    local release=$1 system=$2 choice status
    [ "$system" = mac ] || {
        show_docker_guide "$release" "$system"
        return
    }
    while :; do
        choice=$(screen_choice "$release/installer/menus/install-docker.json") || return 1
        [ "$choice" = install ] || {
            show_docker_guide "$release" "$system"
            return
        }
        status=0
        install_docker_desktop "$release" || status=$?
        # Back on the password question returns to the first question.
        [ "$status" -eq 3 ] || return "$status"
    done
}

# Asks before the step that needs the password, downloads Docker Desktop, checks it, runs its own installer and starts it.
install_docker_desktop() {
    local release=$1 values folder choice download
    folder=$(docker_work_folder) || return 1
    values=$(docker_values "$folder/permission.json" \
        permission_step "Docker Desktop is downloaded from Docker and copied into your Applications folder, which needs your password.")
    choice=$(screen_choice "$release/installer/menus/install-permission.json" "$values") || return 1
    [ "$choice" = continue ] || return 3
    # The download lies in a temporary folder of its own, which the system clears when the installer is stopped.
    download=$(mktemp -d "${TMPDIR:-/tmp}/journal-docker.XXXXXXXX") || return 1
    run_while_waiting "$release" "$folder/download.json" "Downloading Docker Desktop" \
        "It is about 600 MB, so this takes a few minutes." "Downloading" \
        download_docker_desktop "$download" || fail "Docker Desktop did not download: check your internet connection, then try again."
    printf 'Checking the download against Docker'"'"'s checksum\n'
    check_docker_desktop "$download" || fail "The downloaded Docker Desktop does not match Docker's checksum: run the install line again."
    printf 'Opening Docker Desktop'"'"'s installer; this takes a moment\n'
    run_docker_desktop_installer "$download" || fail "Docker Desktop was not installed: nothing else was changed."
    rm -rf -- "$download"
    start_docker mac
    wait_for_docker "$release" mac
}

docker_work_folder() {
    local folder
    folder="$(dirname "$(install_place_file)")/docker"
    mkdir -p "$folder" && chmod 700 "$folder" && printf '%s\n' "$folder"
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
    printf 'Your Mac asks for your password to copy Docker Desktop into Applications.\n'
    sudo "$mount/Docker.app/Contents/MacOS/install" || status=$?
    hdiutil detach "$mount" > /dev/null 2>&1 || :
    return "$status"
}

offer_docker_start() {
    local release=$1 system=$2 folder values choice
    folder=$(docker_work_folder) || return 1
    values=$(docker_values "$folder/start.json" start_text "$(docker_start_text "$system")")
    choice=$(screen_choice "$release/installer/menus/start-docker.json" "$values") || return 1
    [ "$choice" = start ] || return 1
    start_docker "$system"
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
        mac) printf 'Docker is starting. If it opens a window with its terms, accept them there.\n' ;;
        wsl) printf 'Docker Desktop is starting on Windows. Switch this Linux on under Settings, Resources, WSL integration.\n' ;;
        *) printf 'Start Docker, then wait here.\n' ;;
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
    jq -n --args '[$ARGS.positional | _nwise(2) | {key: .[0], value: .[1]}] | from_entries' "$@" > "$file" &&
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
