#!/bin/sh
# Installs Agent Journal version 6 in a new folder and starts it; its updater then keeps it on the newest commit.
#   curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/install.sh | sh
set -eu

main() {
    local folder branch repository email owner_name journal_name system_bridge password private answers
    folder=${JOURNAL_FOLDER:-$HOME/agent-journal}
    branch=${JOURNAL_BRANCH:-version-6}
    repository=${JOURNAL_REPOSITORY:-https://github.com/jessegall/agent-journal}

    require_docker
    private=$(make_private_folder)
    trap "rm -rf -- '$private'" EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    download_branch "$repository" "$branch" "$private/branch.tar.gz"
    journal_name=${JOURNAL_NAME:-Journal}
    owner_name=${JOURNAL_OWNER_NAME:-$(id -un)}
    email=${JOURNAL_OWNER_EMAIL:-owner@journal.local}
    system_bridge=${JOURNAL_SYSTEM_BRIDGE:-off}
    if can_show_menu; then
        prepare_install_menu "$private"
        JOURNAL_BUNDLE=$private/menu/resources/terminal
        TMPDIR=$private
        export JOURNAL_BUNDLE TMPDIR
        . "$JOURNAL_BUNDLE/lib/menu.sh"
        answers=$(show_install_menu "$private" "$journal_name" "$owner_name" "$email") || fail "Nothing was installed."
        journal_name=$(menu_value "$answers" journal)
        owner_name=$(menu_value "$answers" username)
        email=$(menu_value "$answers" email)
        system_bridge=$(menu_value "$answers" systemBridge)
    fi
    check_choices "$journal_name" "$owner_name" "$email" "$system_bridge"
    password=$(read_owner_password)
    offer_removal "$folder"
    unpack_branch "$private/branch.tar.gz" "$folder"
    cd "$folder"
    . scripts/lib/settings.sh
    write_settings "$folder" "$branch" "$repository" "$email" "$system_bridge" "$journal_name"
    take_given_settings
    choose_agent_network
    choose_front_door_port
    choose_docker_socket
    keep_settings_private
    start_updater
    wait_for_install
    provision_owner "$password" "$owner_name"
    start_github_cli "$(pwd -P)"
    print_sign_in "$(read_setting APP_URL)" "$email"
}

# The local runner receives only the short-lived handover code when the owner asks to connect.
start_github_cli() {
    local state=storage/installation/github-cli running
    mkdir -p "$state"
    running=$(cat "$state/pid" 2>/dev/null || true)
    [ -z "$running" ] || ! kill -0 "$running" 2>/dev/null || return 0
    nohup sh scripts/github-cli.sh "$1" </dev/null >/dev/null 2>&1 &
}

# The journal runs in Docker with Compose; nothing is installed without both, nor without the tools that fetch it.
require_docker() {
    local tool
    for tool in curl tar openssl; do
        command -v "$tool" >/dev/null 2>&1 || fail "$tool is needed to install the journal: install it first."
    done
    command -v docker >/dev/null 2>&1 || fail "Docker is needed: install Docker Desktop or Docker Engine first."
    docker info >/dev/null 2>&1 || fail "Docker does not answer: start Docker, then run this again."
    docker compose version >/dev/null 2>&1 || fail "Docker Compose is needed: install the compose plugin first."
}

# An installation already in the folder is removed with its containers and volumes only when the user says yes, in
# JOURNAL_REPLACE or on the terminal, since the script itself arrives on standard input.
offer_removal() {
    local answer=${JOURNAL_REPLACE:-}
    [ -e "$1" ] || return 0
    if [ -z "$answer" ]; then
        printf '%s exists already. Remove it, with its containers and volumes, and install again? [y/N] ' "$1"
        read -r answer < /dev/tty || answer=
    fi
    case "$answer" in
        y | Y | yes) remove_installation "$1" ;;
        *) fail "Nothing was changed. Name another folder with JOURNAL_FOLDER=<folder> to install beside it." ;;
    esac
}

remove_installation() {
    [ ! -f "$1/compose.yaml" ] || (cd "$1" && docker compose --profile updater --profile contained down --volumes --remove-orphans)
    rm -rf "$1"
}

# A folder only the installing user reads, for the download and the install menu; it is removed on every exit.
make_private_folder() {
    mktemp -d "${TMPDIR:-/tmp}/journal-install.XXXXXXXX"
}

download_branch() {
    echo "Downloading $2"
    curl -fsSL "$1/archive/refs/heads/$2.tar.gz" -o "$3"
}

# The branch's files only, never a git checkout, as the updater keeps them; the installer's own files stay out.
unpack_branch() {
    mkdir -p "$2"
    tar -xzf "$1" --strip-components=1 --exclude='*/installer' --exclude='*/installer/*' -C "$2"
}

# The menu shows when a person sits at a terminal; a headless install names its choices in the environment.
can_show_menu() {
    [ -z "${JOURNAL_OWNER_PASSWORD_FD:-}" ] && (: </dev/tty) 2>/dev/null || return 1
    command -v jq >/dev/null 2>&1 || fail "jq is needed for the install menu: install it, or install without a terminal."
}

# The menu's files come from the downloaded branch into the private folder, and run only from there.
prepare_install_menu() {
    local top
    top=$(tar -tzf "$1/branch.tar.gz" | head -n 1)
    top=${top%%/*}
    mkdir "$1/menu"
    tar -xzf "$1/branch.tar.gz" --strip-components=1 -C "$1/menu" "$top/resources/terminal/lib/menu.sh" \
        "$top/resources/terminal/fill.jq" "$top/resources/terminal/menu-draw.jq" "$top/resources/terminal/menu-step.jq" \
        "$top/installer/menus/install.json" "$top/installer/install-state.jq"
    mkdir -p "$1/menu/resources/terminal/menus"
    cp "$1/menu/installer/menus/install.json" "$1/menu/resources/terminal/menus/install.json"
}

show_install_menu() {
    show_menu install install_public_state "$@" </dev/tty 2>/dev/tty
}

# The menu holds only public values: the password is asked after it, where nothing shows it.
install_public_state() {
    jq -n --arg journal "$2" --arg username "$3" --arg email "$4" -f "$1/menu/installer/install-state.jq"
}

check_choices() {
    [ "${#1}" -ge 1 ] && [ "${#1}" -le 200 ] || fail "The journal name needs 1 to 200 characters."
    [ "${#2}" -ge 1 ] && [ "${#2}" -le 200 ] || fail "Your name needs 1 to 200 characters."
    printf '%s' "$3" | grep -Eq '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+$' || fail "$3 is no email address the journal takes."
    case "$4" in off | on) ;; *) fail "The system bridge is off or on, never $4." ;; esac
}

write_settings() {
    cp .env.example .env
    set_setting JOURNAL_ROOT "$1"
    set_setting JOURNAL_HOME "$HOME"
    set_setting JOURNAL_BRANCH "$2"
    set_setting JOURNAL_REPOSITORY "$3.git"
    set_setting COMPOSE_PROJECT_NAME agent-journal
    set_setting COMPOSE_FILE compose.yaml
    set_setting AGENTS_ARRANGEMENT contained
    set_setting COMPOSE_PROFILES contained
    set_setting JOURNAL_OWNER_EMAIL "$4"
    set_setting JOURNAL_SYSTEM_BRIDGE "$5"
    set_setting JOURNAL_NAME "$6"
    set_setting APP_KEY "base64:$(openssl rand -base64 32)"
    keep_credentials_key
    set_setting REVERB_APP_ID "$(openssl rand -hex 4)"
    set_setting REVERB_APP_KEY "$(make_password)"
    set_setting VITE_REVERB_APP_KEY "$(read_setting REVERB_APP_KEY)"
    set_setting REVERB_APP_SECRET "$(make_password)"
}

# A server names its own address, daemon and proxy settings the same way in the environment of the install.
take_given_settings() {
    local name value
    for name in APP_URL APP_ENV APP_DEBUG REVERB_ALLOWED_ORIGINS \
        AGENT_DAEMON_IMAGE AGENT_DAEMON_RUNTIME AGENT_DAEMON_DATA AGENT_DAEMON_SOCKET_GROUP AGENT_DAEMON_APPARMOR \
        JOURNAL_DOCKER_SUBNET JOURNAL_DOCKER_JOURNAL_ADDRESS; do
        value=$(printenv "$name" || true)
        [ -z "$value" ] || set_setting "$name" "$value"
    done
}

# The agent network takes the first range no network of this Docker holds, so two journals on one Docker never
# clash; a range given in the environment stays.
choose_agent_network() {
    local taken third=209
    [ -z "$(read_setting JOURNAL_DOCKER_SUBNET)" ] || return 0
    taken=$(read_network_ranges)
    while printf '%s' "$taken" | grep -qE "172\.30\.0\.0/16|172\.30\.$third\.0/24"; do
        [ "$third" -lt 254 ] || fail "No free range for the agent network: name one with JOURNAL_DOCKER_SUBNET=<range>."
        third=$((third + 1))
    done
    set_setting JOURNAL_DOCKER_SUBNET "172.30.$third.0/24"
    set_setting JOURNAL_DOCKER_JOURNAL_ADDRESS "172.30.$third.10"
}

# The front door is the installation's one published port, the pages and the live updates alike: the first free port
# from 54700 up, unless the environment names the address, which follows it.
choose_front_door_port() {
    local port=54700
    [ -z "$(printenv APP_URL || true)" ] || return 0
    while is_port_taken "$port"; do
        [ "$port" -lt 54799 ] || fail "No free port from 54700 to 54799: name one with APP_PORT=<port>."
        port=$((port + 1))
    done
    set_setting APP_PORT "$port"
    set_setting APP_URL "http://localhost:$port"
}

# The updater talks to the Docker this install uses. On Linux a rootless Docker listens on its own socket, which the
# updater mounts; Docker Desktop and OrbStack serve /var/run/docker.sock to every container themselves.
choose_docker_socket() {
    local endpoint
    [ -z "$(read_setting JOURNAL_DOCKER_SOCKET)" ] || return 0
    [ "$(uname -s)" = Linux ] || return 0
    endpoint=${DOCKER_HOST:-$(docker context inspect --format '{{.Endpoints.docker.Host}}' 2>/dev/null || true)}
    case "$endpoint" in
        "" | unix:///var/run/docker.sock) ;;
        unix://*) set_setting JOURNAL_DOCKER_SOCKET "${endpoint#unix://}" ;;
        *) fail "The journal needs this machine's own Docker, but Docker points at $endpoint." ;;
    esac
}

# The settings hold the owner's password and the keys: only the installing user reads them.
keep_settings_private() {
    chmod 600 .env
}

# curl's exit 7 is a refused connection: nothing listens there.
is_port_taken() {
    local status=0
    curl --silent --max-time 2 --output /dev/null "http://127.0.0.1:$1" || status=$?
    [ "$status" -ne 7 ]
}

read_network_ranges() {
    docker network ls --quiet | xargs docker network inspect --format '{{range .IPAM.Config}}{{.Subnet}} {{end}}'
}

# The updater builds, migrates, makes the owner and starts every service, as it does for each later commit.
start_updater() {
    echo "Building and starting the journal; the first build takes a while"
    docker compose --profile updater up -d --build updater
}

# The updater records the commit it installed, or the one that failed; its log is shown while it works, and a dot
# with the minutes passed while it builds quietly, so the install never looks stuck.
wait_for_install() {
    local waited=0 shown=0 lines
    until [ -f .installed-commit ] || [ -f .failed-commit ]; do
        [ "$waited" -lt 3600 ] || fail "The install is still running after an hour: follow it with docker compose logs -f updater."
        lines=$(docker compose --profile updater logs --no-log-prefix updater 2>/dev/null | wc -l)
        show_progress "$shown" "$lines" "$waited"
        shown=$lines
        refuse_updater_error
        sleep 5
        waited=$((waited + 5))
    done
    echo
    [ -f .installed-commit ] || fail "The install failed: read why with docker compose logs updater."
}

# New lines of the updater's log as they come; otherwise a dot, and every minute how long it has been working.
show_progress() {
    if [ "$2" -gt "$1" ]; then
        echo
        docker compose --profile updater logs --no-log-prefix updater 2>/dev/null | tail -n "+$(($1 + 1))"
    elif [ $(($3 % 60)) -eq 55 ]; then
        printf ' still working, %s min ' $((($3 + 5) / 60))
    else
        printf '.'
    fi
}

# An updater that stopped on an error before it recorded the commit would leave the install waiting for ever.
refuse_updater_error() {
    if docker compose --profile updater logs --no-log-prefix updater 2>/dev/null | grep -qE 'Fatal error|failed to install'; then
        fail "The install stopped on an error, shown above; the whole log is in docker compose logs updater."
    fi
}

# The owner's password is typed where nothing echoes it, or read from the descriptor a headless install names; it is
# never written to a file, an argument or the environment.
read_owner_password() {
    if [ -n "${JOURNAL_OWNER_PASSWORD_FD:-}" ]; then
        read_given_password "$JOURNAL_OWNER_PASSWORD_FD"
    elif (: </dev/tty) 2>/dev/null; then
        ask_password
    else
        fail "No terminal to type the owner password: name a descriptor that holds it in JOURNAL_OWNER_PASSWORD_FD."
    fi
}

read_given_password() {
    local password
    case "$1" in '' | *[!0-9]*) fail "JOURNAL_OWNER_PASSWORD_FD names a descriptor by its number." ;; esac
    IFS= read -r password <&"$1" || true
    require_password "$password"
    printf '%s\n' "$password"
}

ask_password() {
    local password repeated
    trap 'stty echo </dev/tty' EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    stty -echo </dev/tty
    printf 'Choose the owner password: ' >/dev/tty
    IFS= read -r password </dev/tty
    printf '\nType it again: ' >/dev/tty
    IFS= read -r repeated </dev/tty
    printf '\n' >/dev/tty
    require_password "$password"
    [ "$password" = "$repeated" ] || fail "The two passwords differ: run the installer again."
    printf '%s\n' "$password"
}

require_password() {
    [ "${#1}" -ge 8 ] || fail "The owner password needs at least 8 characters."
}

# The password reaches the app through the input of one command, which keeps only its hash.
provision_owner() {
    echo "Making the owner account"
    printf '%s\n' "$1" | docker compose exec -T app php artisan access:owner-provision --name="$2" ||
        fail "The owner account could not be made: read why with docker compose logs app."
}

print_sign_in() {
    echo
    echo "Agent Journal is running at $1"
    echo "Sign in as $2 with the password you chose"
    echo "The folder is $(pwd); docker compose logs -f updater shows each update."
}

make_password() {
    openssl rand -hex 16
}

fail() {
    echo "$1" >&2
    exit 1
}

main "$@"
