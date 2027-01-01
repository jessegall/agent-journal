#!/bin/sh
# Shared by the install and update scripts: the settings files of an installation and waiting for it to answer.
#   . scripts/lib/settings.sh; . scripts/lib/random.sh; . scripts/lib/lock.sh; . scripts/lib/networks.sh;
#   . scripts/lib/installation.sh

# The name under which the page files reach the live updates, the same in every journal so that one build of them fits
# all. It opens nothing: each channel needs a signed-in session, which the installation's own secret signs.
PUBLIC_WEBSOCKET_KEY=journal6

# Writes the id of this installation to .env, where Compose reads it for the label on what it makes. The database keeps
# the id, so .env stays as it is when the database cannot be asked.
keep_installation_id() {
    local name id
    name=$(read_setting DB_DATABASE)
    id=$(docker compose exec -T postgres psql -qtAX -U "$(read_setting DB_USERNAME)" -d "${name:-journal}" \
        -c "SELECT value::jsonb #>> '{}' FROM setting_values WHERE key = 'installation.id'" < /dev/null 2> /dev/null) || return 0
    case $id in '' | *[!0-9a-z]*) return 0 ;; esac
    set_setting JOURNAL_INSTALLATION "$id"
}

# Writes .env from .env.example, with this installation's keys, database password, project name, port and address.
write_environment() {
    local folder=$1 port=$2 host=${3:-localhost} place=${4:-machine}
    cp .env.example .env
    set_setting COMPOSE_PROJECT_NAME "$(name_installation "$folder")"
    # A browser shares the cookies of localhost between ports, so each journal of a machine has its own cookie name.
    set_setting SESSION_COOKIE "$(read_setting COMPOSE_PROJECT_NAME)-session"
    set_setting COMPOSE_FILE compose.yaml
    fit_service_memory
    set_setting APP_KEY "base64:$(random_base64 32)"
    run_as_production
    set_setting APP_NAME "\"${JOURNAL_NAME:-Agent Journal}\""
    set_setting APP_PORT "$port"
    set_setting APP_URL "http://$host:$port"
    write_where_it_runs "$place" "$host"
    write_reach "${JOURNAL_REACH:-address}" "${JOURNAL_DOMAIN:-}"
    [ -z "${JOURNAL_PLAY_PORT+given}" ] || set_setting JOURNAL_PLAY_PORT "$JOURNAL_PLAY_PORT"
    write_play_port
    set_setting DB_PASSWORD "$(random_hex 16)"
    set_setting REVERB_APP_ID "$(random_hex 4)"
    set_setting REVERB_APP_KEY "$PUBLIC_WEBSOCKET_KEY"
    set_setting VITE_REVERB_APP_KEY "$PUBLIC_WEBSOCKET_KEY"
    set_setting REVERB_APP_SECRET "$(random_hex 16)"
    set_setting LOCAL_SIGN_IN_EMAIL ""
    set_setting LOCAL_SIGN_IN_PASSWORD ""
    set_setting JOURNAL_PROJECTS_FOLDER "$folder/projects"
    write_agents_network
    if [ "$place" = server ]; then
        write_system_bridge off
    else
        write_system_bridge "${JOURNAL_SYSTEM_BRIDGE:-off}"
    fi
    chmod 600 .env
}

# An installed journal runs as one: no page shows its code or its settings when something fails, and nothing meant for
# developing it is on.
run_as_production() {
    set_setting APP_ENV production
    set_setting APP_DEBUG false
}

# Sizes the Compose reservations and worker limits from the memory available to the Docker engine.
fit_service_memory() {
    local bytes megabytes small medium large
    bytes=$(docker info --format '{{.MemTotal}}' 2>/dev/null) || return 0
    case $bytes in ''|*[!0-9]*) return 0 ;; esac
    megabytes=$((bytes / 1048576))
    [ "$megabytes" -gt 0 ] || return 0
    small=$(service_megabytes "$((megabytes / 64))" 32 256)
    medium=$(service_megabytes "$((megabytes / 16))" 128 1024)
    large=$(service_megabytes "$((megabytes / 8))" 256 2048)
    set_setting JOURNAL_MEMORY_SMALL "${small}m"
    set_setting JOURNAL_MEMORY_MEDIUM "${medium}m"
    set_setting JOURNAL_MEMORY_LARGE "${large}m"
    fit_php_service_memory "$large" "$medium"
}

# Keeps PHP service limits in step with their worker counts and the engine's capacity.
fit_php_service_memory() {
    local cores budget workers background worker credentials scheduler long
    command -v jq >/dev/null 2>&1 || return 0
    [ -f installer/service-memory-budget.jq ] || return 0
    cores=$(docker info --format '{{.NCPU}}' 2>/dev/null) || return 0
    case $cores in ''|*[!0-9]*) return 0 ;; esac
    budget=$(HOME=/dev/null jq -nr -L installer --argjson cores "$cores" --argjson worker "$1" --argjson credentials "$2" '
        include "service-memory-budget";
        hook_budget($cores) as $hook
        | php_service_budgets($worker; $credentials)
        | [$hook.workers, $hook.limitMiB, .worker, .credentials, .scheduler, .long] | @tsv') || return 0
    read -r workers background worker credentials scheduler long <<EOF
$budget
EOF
    set_setting JOURNAL_HOOK_WORKERS "$workers"
    set_setting JOURNAL_BACKGROUND_MEMORY "${background}m"
    set_setting JOURNAL_PHP_WORKER_MEMORY "${worker}m"
    set_setting JOURNAL_CREDENTIALS_MEMORY "${credentials}m"
    set_setting JOURNAL_SCHEDULER_MEMORY "${scheduler}m"
    set_setting JOURNAL_LONG_MEMORY "${long}m"
}

# Keeps a share large enough for a service to run and within its useful range on a large machine.
service_megabytes() {
    if [ "$1" -lt "$2" ]; then
        printf '%s\n' "$2"
    elif [ "$1" -gt "$3" ]; then
        printf '%s\n' "$3"
    else
        printf '%s\n' "$1"
    fi
}

# Two journals on one machine never share the addresses of their agents' network.
write_agents_network() {
    local range
    range=$(find_free_range) || {
        print_text installation.no_range >&2
        return 1
    }
    set_setting JOURNAL_DOCKER_SUBNET "$range.0/24"
    set_setting JOURNAL_DOCKER_JOURNAL_ADDRESS "$range.10"
}

# A journal reached at a domain has that address; one that serves its domain itself also answers on ports 80 and 443,
# where the front door fetches and renews the domain's certificate.
write_reach() {
    [ "$1" != address ] && [ -n "$2" ] || return 0
    set_setting APP_URL "https://$2"
    [ "$1" = served ] || return 0
    set_setting JOURNAL_DOMAIN "$2"
    # Everyone comes in over HTTPS there, so the plain port answers this machine alone.
    set_setting APP_BIND 127.0.0.1
    add_compose_file compose.domain.yaml
    write_front_door_ipv6
}

# Play on this machine runs at a door with a port of its own. A line that stands in .env stays, also an empty one, which
# keeps Play off. A journal on a server or in a cluster plays at a domain of its own instead.
write_play_port() {
    local port
    [ "$(read_setting JOURNAL_ON_SERVER)" != yes ] && [ "$(read_setting JOURNAL_PLACE)" != cluster ] &&
        [ -z "$(read_setting JOURNAL_DOMAIN)" ] && ! grep -q '^JOURNAL_PLAY_PORT=' .env || return 0
    port=$(find_play_port) || return 0
    set_setting JOURNAL_PLAY_PORT "$port"
}

# Prints the first port from 54710 that nothing listens on and no journal of this user has, or fails.
find_play_port() {
    local port=${JOURNAL_FIRST_PLAY_PORT:-54710} last
    last=$((port + 99))
    while [ "$port" -le "$last" ]; do
        if ! is_journal_port "$port" && ! is_port_taken "$port"; then
            printf '%s\n' "$port"
            return 0
        fi
        port=$((port + 1))
    done
    return 1
}

# Whether this journal or a listed one of this user is set to the port, also one that is stopped now.
is_journal_port() {
    local list name folder tab
    [ "$1" != "$(read_setting APP_PORT)" ] || return 0
    list=$(print_installation_list)
    [ -f "$list" ] || return 1
    tab=$(printf '\t')
    while IFS=$tab read -r name folder || [ -n "$name" ]; do
        [ "$1" != "$(read_setting APP_PORT "$folder")" ] && [ "$1" != "$(read_setting JOURNAL_PLAY_PORT "$folder")" ] ||
            return 0
    done < "$list"
    return 1
}

# Caddy takes each domain once, so Play never has the journal's own: has_play_domain_apart <play> <journal>
has_play_domain_apart() {
    [ -z "$1" ] || [ "$(in_lower_case "$1")" != "$(in_lower_case "$2")" ]
}

in_lower_case() {
    printf '%s' "$1" | tr '[:upper:]' '[:lower:]'
}

# Keeps the front door's network family after testing whether Docker can allocate an IPv6 subnet.
write_front_door_ipv6() {
    local project probe result=false
    [ -n "$(read_setting JOURNAL_DOMAIN)" ] && [ -z "$(read_setting JOURNAL_WEB_IPV6)" ] || return 0

    project=$(read_setting COMPOSE_PROJECT_NAME)
    if probe=$(docker network create --label "$(print_installation_label)" --ipv6 "$project-ipv6-check-$$" 2>/dev/null) &&
        [ -n "$probe" ] && docker network rm "$probe" >/dev/null 2>&1; then
        result=true
    fi

    set_setting JOURNAL_WEB_IPV6 "$result"
}

# A journal on a server answers on the server's own addresses, takes the browser's live updates from any address it is
# reached at, such as a domain in front of it, and says so in its settings; one on this machine answers on localhost alone.
write_where_it_runs() {
    if [ "$1" = server ]; then
        set_setting JOURNAL_ON_SERVER yes
        write_setup_code
        set_setting APP_BIND 0.0.0.0
        allow_live_origins
        return
    fi
    set_setting JOURNAL_ON_SERVER no
    set_setting APP_BIND 127.0.0.1
}

# A server is open to anybody who finds it, so its first account is made with a code only the installer prints.
write_setup_code() {
    [ "$(read_setting JOURNAL_ON_SERVER)" = yes ] && [ -z "$(read_setting JOURNAL_SETUP_CODE)" ] || return 0
    set_setting JOURNAL_SETUP_CODE "$(random_hex 8)"
}

# Prints where the first account is made of the journal at the address: with its code when it has one.
print_setup_address() {
    printf '%s/setup%s\n' "$1" "${2:+/open/$2}"
}

# The code of the setup address, for who opens the journal without it; nothing for a journal without a code.
print_setup_code_line() {
    case "$1" in
        */setup/open/*) print_text install.setup_code code "${1##*/}" ;;
    esac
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
    if [ "$(id -u)" -eq 0 ]; then
        echo "journal-$name"
    else
        echo "journal-$(print_user_name)-$name"
    fi
}

# The user's name as it may stand in a Compose name. Users share one Docker, and each keeps its own list of names, so
# the user's name keeps two users' journals in folders of one name apart.
print_user_name() {
    id -un | tr '[:upper:]' '[:lower:]' | tr -c 'a-z0-9_\n-' '-'
}

# Prints the Compose name of the installation in the folder: the one it was given, or its folder's name for one older
# than that. Two installations never share it, so their containers and volumes stay apart.
find_installation_name() {
    local name
    name=$(read_setting COMPOSE_PROJECT_NAME "$1")
    if [ -n "$name" ]; then printf '%s\n' "$name"; else read_project_name "$1"; fi
}

# Where this user's installations are listed, one "name<TAB>folder" a line.
print_installation_list() {
    printf '%s\n' "${XDG_STATE_HOME:-$HOME/.local/state}/journal/installations"
}

# Lists the installation that moved from one folder to another at its new one, under the Compose name it has.
relist_installation() {
    local from=$1 to=$2 name
    name=$(find_installation_name "$to")
    unlist_installation "$from" || return 1
    unlist_installation "$to"
    printf '%s\t%s\n' "$name" "$to" >> "$(print_installation_list)"
}

# Takes the folder's installation out of the list, which frees its Compose name.
unlist_installation() {
    local list name folder tab
    list=$(print_installation_list)
    tab=$(printf '\t')
    mkdir -p "$(dirname "$list")" && : >> "$list" || return 1
    until acquire_lock "$list.lock"; do sleep 1; done
    while IFS=$tab read -r name folder || [ -n "$name" ]; do
        [ "$folder" = "$1" ] || printf '%s\t%s\n' "$name" "$folder"
    done < "$list" > "$list.new"
    mv "$list.new" "$list"
    drop_lock "$list.lock"
}

# Gives the folder a Compose name of its own, its folder's name with a number when another installation has it, and
# keeps it in the list of installations of this user. The list is read and written under a lock.
name_installation() {
    local folder=$1 list lock name
    list=$(print_installation_list)
    lock="$list.lock"
    mkdir -p "$(dirname "$list")" && : >> "$list" || return 1
    until acquire_lock "$lock"; do sleep 1; done
    name=$(free_installation_name "$list" "$folder")
    printf '%s\t%s\n' "$name" "$folder" >> "$list"
    drop_lock "$lock"
    printf '%s\n' "$name"
}

# The name the folder had, or the folder's name with the first number no other folder in the list holds.
free_installation_name() {
    local list=$1 folder=$2 base name number=1
    name=$(read_listed_name "$folder" < "$list")
    if [ -n "$name" ]; then printf '%s\n' "$name"; return; fi
    base=$(read_project_name "$folder")
    name=$base
    while name_is_listed "$name" < "$list"; do
        number=$((number + 1))
        name="$base-$number"
    done
    printf '%s\n' "$name"
}

# The name the list read from standard input gives the folder, one "name<TAB>folder" a line.
read_listed_name() {
    local name folder tab
    tab=$(printf '\t')
    while IFS=$tab read -r name folder || [ -n "$name" ]; do
        if [ "$folder" = "$1" ]; then
            printf '%s\n' "$name"
            return 0
        fi
    done
}

# Whether a folder in the list read from standard input has the name.
name_is_listed() {
    local name folder tab
    tab=$(printf '\t')
    while IFS=$tab read -r name folder || [ -n "$name" ]; do
        [ "$name" != "$1" ] || return 0
    done
    return 1
}

# Whether a folder of a project stands in the volume of the agents' Docker; also yes when the volume cannot be read.
holds_agent_folders() {
    local image names
    image=$(docker ps --all --filter "volume=$1" --format '{{.Image}}' 2> /dev/null | head -n 1)
    [ -n "$image" ] || return 0
    names=$(docker run --rm --log-driver none --label "$(print_installation_label)" --network none --user 0 \
        --entrypoint ls --volume "$1:/data:ro" "$image" /data/volumes 2> /dev/null) || return 0
    printf '%s\n' "$names" | grep -q '^journal-'
}

# Prints where the installation in the folder keeps what agents made, one place a line; nothing when there is none.
list_agent_storage() {
    local folder=$1 volume
    volume="$(find_installation_name "$folder")_agent-docker-data"
    if docker volume inspect --format '{{.Name}}' "$volume" >/dev/null 2>&1 && holds_agent_folders "$volume"; then
        printf '  %s\n' "$(print_text installation.volume volume "$volume")"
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
list_kept_entries() {
    printf '%s\n' .env .credentials.env .installed-commit .installed-commit.new .installed-extensions .installed-extensions.new .update backups storage extensions projects project-exports project-checkouts
}

# Prints the commit the installation is at, which is written once it answers; fails when the file is missing.
read_installed_commit() {
    [ -s .installed-commit ] || return 1
    tr -d ' \n' < .installed-commit
}

# Records the commit the installation is at, in one step: a cut leaves the old mark or the new one, never half of one.
write_installed_commit() {
    printf '%s\n' "$1" > .installed-commit.new
    mv -f .installed-commit.new .installed-commit
    print_extensions_mark > .installed-extensions.new
    mv -f .installed-extensions.new .installed-extensions
}

# A mark for what extensions are installed, beside the commit: a change of an extension moves only this one.
print_extensions_mark() {
    [ -f extensions/installed.json ] || { printf 'none\n' && return 0; }
    cksum < extensions/installed.json
}

# Makes every folder the services share with this machine before they start, as a folder Docker makes is root's.
prepare_shared_folders() {
    prepare_host_folders && prepare_backups_folder
}

# The updater and the GitHub login run as the user of this machine and write in these; one Docker made before is handed
# over to that user.
prepare_host_folders() {
    local folder
    for folder in storage/installation/requests storage/installation/reports storage/installation/github-cli; do
        mkdir -p "$folder" || return 1
        [ -w "$folder" ] || docker compose exec -T app chown -R "$(id -u):$(id -g)" "/app/$folder" || return 1
    done
}

# The agent daemon runs rootless as uid 1000 and writes the backups as that uid.
prepare_backups_folder() {
    local folder
    folder=$(read_setting JOURNAL_BACKUPS_FOLDER)
    folder=${folder:-./backups/projects}
    mkdir -p "$folder" || return 1
    [ "$(uname -s)" = Darwin ] && return 0
    chown 1000:1000 "$folder" 2> /dev/null || chmod 0777 "$folder"
}

# Every channel of the live updates is private and needs the signed-in session, so a journal on a server takes them
# from any address it is reached at, a domain in front of it included.
allow_live_origins() {
    [ "$(read_setting JOURNAL_ON_SERVER)" = yes ] || return 0
    set_setting REVERB_ALLOWED_ORIGINS '*'
}

# Gives a fresh database its tables.
prepare_database() {
    docker compose exec -T app php artisan migrate --force
}

# Makes the agent images the release that runs needs, so no first start waits for one; fails when one cannot be made and
# no earlier one fits.
make_agent_images() {
    run_in_app php artisan agent-images:ready < /dev/null
}

# Builds the agent images in the background, so a first sign-in finds them ready; a failed start only means it builds
# then. It never copies its own input: the sh of a Mac that reads the installer from a pipe can crash on that.
build_agent_images() {
    local worker waited=0
    quietly run_in_app php artisan agent-images:build < /dev/null &
    worker=$!
    while kill -0 "$worker" 2> /dev/null && [ "$waited" -lt "$APP_COPY_SECONDS" ]; do
        sleep 1
        waited=$((waited + 1))
    done
    stop_at_once "$worker"
    wait "$worker" 2> /dev/null || :
}
