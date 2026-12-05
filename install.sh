#!/bin/sh
# Installs Agent Journal version 6 in a new folder and starts it; its updater then keeps it on the newest commit.
#   curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/install.sh | sh
set -eu

main() {
    local folder branch repository email password
    folder=${JOURNAL_FOLDER:-$HOME/agent-journal}
    branch=${JOURNAL_BRANCH:-version-6}
    repository=${JOURNAL_REPOSITORY:-https://github.com/jessegall/agent-journal}
    email=${JOURNAL_OWNER_EMAIL:-owner@journal.local}

    require_docker
    password=$(read_owner_password)
    offer_removal "$folder"
    fetch_branch "$repository" "$branch" "$folder"
    cd "$folder"
    . scripts/lib/settings.sh
    write_settings "$folder" "$branch" "$repository" "$email"
    take_given_settings
    choose_agent_network
    choose_front_door_port
    choose_docker_socket
    keep_settings_private
    start_updater
    wait_for_install
    provision_owner "$password"
    print_sign_in "$(read_setting APP_URL)" "$email"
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

# The branch's files only, never a git checkout, as the updater keeps them.
fetch_branch() {
    echo "Downloading $2 into $3"
    mkdir -p "$3"
    curl -fsSL "$1/archive/refs/heads/$2.tar.gz" | tar -xz --strip-components=1 -C "$3"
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
    set_setting APP_KEY "base64:$(openssl rand -base64 32)"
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
    printf '%s\n' "$1" | docker compose exec -T app php artisan access:owner-provision ||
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
