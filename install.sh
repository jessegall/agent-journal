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
    password=$(make_password)

    require_docker
    refuse_existing "$folder"
    fetch_branch "$repository" "$branch" "$folder"
    cd "$folder"
    . scripts/lib/settings.sh
    write_settings "$folder" "$branch" "$repository" "$email" "$password"
    start_updater
    wait_for_install
    print_sign_in "$(read_setting APP_URL)" "$email" "$password"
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

refuse_existing() {
    [ ! -e "$1" ] || fail "$1 exists already: remove it, or name another folder with JOURNAL_FOLDER=<folder>."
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
    set_setting JOURNAL_BRANCH "$2"
    set_setting JOURNAL_REPOSITORY "$3.git"
    set_setting COMPOSE_PROJECT_NAME agent-journal
    set_setting AGENTS_ARRANGEMENT contained
    set_setting COMPOSE_PROFILES contained
    set_setting JOURNAL_OWNER_EMAIL "$4"
    set_setting JOURNAL_OWNER_PASSWORD "$5"
    set_setting APP_KEY "base64:$(openssl rand -base64 32)"
    set_setting REVERB_APP_KEY "$(make_password)"
    set_setting VITE_REVERB_APP_KEY "$(read_setting REVERB_APP_KEY)"
    set_setting REVERB_APP_SECRET "$(make_password)"
}

# The updater builds, migrates, makes the owner and starts every service, as it does for each later commit.
start_updater() {
    echo "Building and starting the journal; the first build takes a while"
    docker compose --profile updater up -d --build updater
}

# The updater records the commit it installed, or the one that failed.
wait_for_install() {
    local waited=0
    until [ -f .installed-commit ] || [ -f .failed-commit ]; do
        [ "$waited" -lt 3600 ] || fail "The install is still running after an hour: follow it with docker compose logs -f updater."
        sleep 10
        waited=$((waited + 10))
    done
    [ -f .installed-commit ] || fail "The install failed: read why with docker compose logs updater."
}

print_sign_in() {
    echo
    echo "Agent Journal is running at $1"
    echo "Sign in as $2 with the password $3"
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
