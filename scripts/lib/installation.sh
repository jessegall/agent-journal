#!/bin/sh
# Shared by the install and update scripts: the settings files of an installation and waiting for it to answer.
#   . scripts/lib/settings.sh; . scripts/lib/random.sh; . scripts/lib/installation.sh

# Writes .env from .env.example, with this installation's keys, database password, project name, port and address.
write_environment() {
    local folder=$1 port=$2 key
    cp .env.example .env
    set_setting COMPOSE_PROJECT_NAME "$(read_project_name "$folder")"
    set_setting COMPOSE_FILE compose.yaml
    set_setting APP_KEY "base64:$(random_base64 32)"
    set_setting APP_DEBUG false
    set_setting APP_PORT "$port"
    set_setting APP_URL "http://localhost:$port"
    set_setting DB_PASSWORD "$(random_hex 16)"
    set_setting REVERB_APP_ID "$(random_hex 4)"
    key=$(random_hex 16)
    set_setting REVERB_APP_KEY "$key"
    set_setting VITE_REVERB_APP_KEY "$key"
    set_setting REVERB_APP_SECRET "$(random_hex 16)"
    set_setting LOCAL_SIGN_IN_EMAIL ""
    set_setting LOCAL_SIGN_IN_PASSWORD ""
    set_setting JOURNAL_PROJECTS_FOLDER "$folder/projects"
    write_system_bridge "${JOURNAL_SYSTEM_BRIDGE:-off}"
    chmod 600 .env
}

# The system bridge shares the home folder with the journal, read only, only when the installer is told on.
write_system_bridge() {
    if [ "$1" = on ]; then
        set_setting JOURNAL_SYSTEM_BRIDGE on
        set_setting JOURNAL_BRIDGE_FOLDER "$HOME"
        return
    fi
    set_setting JOURNAL_SYSTEM_BRIDGE off
    set_setting JOURNAL_BRIDGE_FOLDER ""
}

# Writes the credentials key into .credentials.env, the one file only the credentials service reads.
write_credentials_key() {
    printf 'INTEGRATION_CREDENTIALS_KEY=%s\n' "$(random_base64 32)" > .credentials.env
    chmod 600 .credentials.env
}

# Prints the Compose project name of the folder: its own name in lowercase letters, digits, dashes and underscores.
read_project_name() {
    local name
    name=$(basename "$1" | tr '[:upper:]' '[:lower:]' | tr -c 'a-z0-9_\n-' '-')
    echo "journal-$name"
}

# Prints where the installation in the folder keeps what agents made, one place a line; nothing when there is none.
list_agent_storage() {
    local folder=$1 volume
    volume="$(read_project_name "$folder")_agent-docker-data"
    if docker volume inspect --format '{{.Name}}' "$volume" >/dev/null 2>&1; then
        echo "  the Docker volume $volume"
    fi
    if [ -n "$(ls -A "$folder/projects" 2>/dev/null)" ]; then
        echo "  the folder $folder/projects"
    fi
}

# Waits until the address answers its /up page, for at most the given seconds; fails when it never does.
wait_for_up() {
    local address=$1 seconds=$2 waited=0
    until curl -fsS --max-time 3 --output /dev/null "$address/up" 2>/dev/null; do
        [ "$waited" -lt "$seconds" ] || return 1
        sleep 1
        waited=$((waited + 1))
    done
}

# Prints the top-level names of an installation that belong to its owner and its data, never to a release: an update
# leaves them as they are.
kept_entries() {
    printf '%s\n' .env .credentials.env .installed-commit .update backups storage projects project-exports project-checkouts
}

# Prints the commit the installation is at, which is written once it answers; fails when the file is missing.
read_installed_commit() {
    [ -s .installed-commit ] || return 1
    tr -d ' \n' < .installed-commit
}

# Records the commit the installation is at.
write_installed_commit() {
    printf '%s\n' "$1" > .installed-commit
}
