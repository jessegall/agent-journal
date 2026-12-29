#!/bin/sh
# Keeps the reports of a development checkout, with the commit it points to as the newest version. An update migrates
# and writes that commit to .installed-commit, which restarts the services. A checkout of its own first moves to the branch
# of JOURNAL_PROJECT_REPOSITORY. Runs as a service of the development stack; UPDATER_ROUND=once runs one round.
set -eu

. "$(dirname "$0")/../../scripts/lib/update-status.sh"
. "$(dirname "$0")/../../scripts/lib/update-requests.sh"
. "$(dirname "$0")/../../scripts/lib/lock.sh"

PAGE_FILES_SCRIPT=.docker/dev/page-files.sh

# How often the updater looks for the new server, which every request waits for.
LOOKS_PER_SECOND=5

main() {
    local updates
    updates=storage/installation/reports
    mkdir -p "$updates"
    if [ "${UPDATER_ROUND:-}" = once ]; then
        run_round "$updates"
        return
    fi
    while :; do
        run_round "$updates"
        sleep "${UPDATER_POLL_SECONDS:-5}"
    done
}

# One round: writes the status with the checkout's commit as the newest, notifies the journal when that moved, and
# updates when the journal asked for it.
run_round() {
    local updates=$1 installed known newest
    [ ! -s "$updates/development-release" ] || return 0
    prepare_updater_folders . || return 0
    take_requests . "$updates" request
    installed=$(read_installed_commit)
    known=$(read_status_value "$updates" newest)
    newest=$(read_checkout_commit "$known")
    write_status "$updates" "$installed" "$newest" no "$(read_status_value "$updates" result)" \
        "$(read_status_value "$updates" step)" "$(read_status_value "$updates" started)" \
        "$(read_status_value "$updates" target)" "$(read_status_value "$updates" finished)"
    [ "$newest" = "$known" ] || notify_update
    if read_taken . request > /dev/null; then
        if follows_project && [ -n "${JOURNAL_RELEASES_FOLDER:-}" ] && [ "$newest" != "$installed" ]; then
            request_development_release "$updates" "$installed" "$newest"
            return
        fi
        drop_taken . "$updates" request
        run_update "$updates" "$installed" "$newest"
    fi
}

# Queues the development update for the machine that runs Docker.
request_development_release() {
    local request=$1/development-release
    [ -n "$3" ] || return 0
    printf '%s %s\n' "$2" "$3" > "$request.new"
    mv -f "$request.new" "$request"
    drop_taken . "$1" request
}

read_installed_commit() {
    cat .installed-commit 2> /dev/null || printf 'unknown\n'
}

# Whether the journal runs from a checkout of its own, beside the project it follows.
follows_project() {
    [ -n "${JOURNAL_PROJECT_REPOSITORY:-}" ] && [ -d "$JOURNAL_PROJECT_REPOSITORY" ]
}

# The commit the checkout points to, or the tip of the branch it follows, or the one given when Git does not answer.
read_checkout_commit() {
    local commit
    if commit=$(read_newest_commit 2> /dev/null); then
        printf '%s\n' "$commit"
        return
    fi
    printf '%s\n' "$1"
}

read_newest_commit() {
    if follows_project; then
        git --git-dir="$JOURNAL_PROJECT_REPOSITORY" rev-parse --verify "refs/heads/${JOURNAL_CHECKOUT_BRANCH:-version-6}"
        return
    fi
    git rev-parse HEAD
}

# Gets the commit from the project, unless the checkout has it.
fetch_commit() {
    git cat-file -e "$1^{commit}" 2> /dev/null || git fetch --quiet "$JOURNAL_PROJECT_REPOSITORY" "$1"
}

# Builds the page files of the commit while the journal works on, with the script of that commit, which knows what it is
# built from. The files of the project itself come from Vite's service, and so do those of a commit without the script.
build_page_files() {
    follows_project || return 0
    fetch_commit "$1" || return 1
    git cat-file -e "$1:$PAGE_FILES_SCRIPT" 2> /dev/null || return 0
    git show "$1:$PAGE_FILES_SCRIPT" | sh -s build "$1"
}

# Has the journal serve the page files built for the commit the checkout is on now.
serve_page_files() {
    follows_project && [ -f "$PAGE_FILES_SCRIPT" ] || return 0
    sh "$PAGE_FILES_SCRIPT" serve
}


# Puts the checkout on the commit, with the PHP packages it asks for. A checkout that does not follow the project is on
# its commit already.
move_checkout() {
    local before key=
    follows_project || return 0
    before=$(git rev-parse HEAD) || return 1
    fetch_commit "$1" || return 1
    git diff --quiet "$before" "$1" -- composer.lock || key=$(php artisan journal:github-key 2> /dev/null) || :
    note_step 'files of the commit'
    git checkout --quiet --force --detach "$1" || return 1
    git diff --quiet "$before" "$1" -- composer.lock ||
        printf '%s' "$key" | sh .docker/app/install-packages.sh /dev/stdin --no-interaction --quiet
}

# Builds the page files, and only then has requests wait: moves a checkout of its own to the commit, refreshes the class
# map, migrates the database and serves the new page files. What it prints is kept for the settings. On success it writes
# the commit as installed; a checkout that moved goes back when that fails.
run_update() {
    local updates=$1 installed=$2 newest=$3 started result=updated step= before
    before=$(git rev-parse HEAD 2> /dev/null) || before=
    started=$(date +%s)
    write_status "$updates" "$installed" "$newest" yes running build "$started" "$newest"
    notify_update
    build_page_files "$newest" > "$updates/last.log" 2>&1 &
    if ! wait_with_status $! "$updates" "$installed" "$newest" yes running build "$started" "$newest"; then
        write_status "$updates" "$installed" "$newest" no failed build "$started" "$newest" "$(date +%s)"
        notify_update
        return
    fi
    write_status "$updates" "$installed" "$newest" yes running install "$started" "$newest"
    notify_update
    ! follows_project || fetch_commit "$newest" >> "$updates/last.log" 2>&1 || :
    note_step 'requests wait' >> "$updates/last.log"
    hold_requests
    if move_checkout "$newest" >> "$updates/last.log" 2>&1 &&
        migrate_database "$before" "$newest" >> "$updates/last.log" 2>&1 &&
        serve_page_files >> "$updates/last.log" 2>&1; then
        note_step 'new server' >> "$updates/last.log"
        restart_on "$newest"
        report_service_change "$installed" "$newest" "$updates" >> "$updates/last.log" 2>&1 || :
        installed=$newest
    else
        result=failed
        step=install
        ! follows_project || [ -z "$before" ] || move_checkout "$before" >> "$updates/last.log" 2>&1 || :
    fi
    release_requests
    note_step 'requests go on' >> "$updates/last.log"
    ! keeps_namespaces "$before" "$newest" || list_classes
    [ "$result" = failed ] || build_agent_images
    write_status "$updates" "$installed" "$newest" no "$result" "$step" "$started" "$newest" "$(date +%s)"
    notify_update
}

# Reports a changed image of the app, and asks the host to start the services the update added and to build anew the
# images that hold their code.
report_service_change() {
    git cat-file -e "$1^{commit}" 2> /dev/null || return 0
    [ "$1" != "$2" ] || return 0
    printf '%s %s\n' "$1" "$2" > "$3/development-services.new"
    mv -f "$3/development-services.new" "$3/development-services"
    if ! git diff --quiet "$1" "$2" -- .docker/app; then
        printf 'The image of the app changed. Run in the project folder: %s\n' 'docker compose build && docker compose up -d'
    elif ! git diff --quiet "$1" "$2" -- rust compose.yaml compose.override.yaml; then
        printf 'The programs or the services changed. Run in the project folder: %s\n' \
            'docker compose build app hooks && docker compose up -d'
    fi
}

# Prints when each update step starts.
note_step() {
    printf '%s %s\n' "$(date +%T)" "$1"
}

# Has every request wait, from before the files change until the services run the new code.
hold_requests() {
    php artisan down > /dev/null 2>&1 || :
}

# Lets the requests that waited go on.
release_requests() {
    php artisan up > /dev/null 2>&1 || :
}

# Writes the commit as installed, which restarts the services, and waits until the app's server is a new one. The
# requests the old one holds are sent on to the new one just before it stops.
restart_on() {
    local before waited=0
    before=$(read_server)
    php artisan journal:hand-over > /dev/null 2>&1 || :
    printf '%s\n' "$1" > .installed-commit
    while [ -n "$before" ] && [ "$(read_server)" = "$before" ] &&
        [ "$waited" -lt $((${UPDATER_RESTART_SECONDS:-60} * LOOKS_PER_SECOND)) ]; do
        sleep 0.2
        waited=$((waited + 1))
    done
    rm -f storage/framework/handed-over
}

# What the app's server last wrote about itself as it started; nothing when none runs.
read_server() {
    cat storage/logs/octane-server-state.json 2> /dev/null || :
}

# A new domain brings a namespace of its own, which the class map needs before the journal boots to migrate. Without one
# the old map does until requests go on, as PHP finds a class that is not in it by its name: migrate_database <before>
# <after>
migrate_database() {
    if keeps_namespaces "$1" "$2"; then
        forget_deleted_classes "$1" "$2"
    else
        note_step 'list of classes'
        list_classes
    fi
    note_step 'migrations'
    php artisan migrate --force
}

# Whether both commits have the same namespaces and packages. Never for a checkout people work in, whose files can
# differ from its commit: keeps_namespaces <before> <after>
keeps_namespaces() {
    follows_project && [ -n "$1" ] && git diff --quiet "$1" "$2" -- composer.json composer.lock 2> /dev/null
}

# Takes the classes whose file is gone out of the map, as PHP fails on the file of one that is still in it:
# forget_deleted_classes <before> <after>
forget_deleted_classes() {
    local lines map
    lines=$(git diff --name-only --no-renames --diff-filter=D "$1" "$2" -- '*.php' | sed "s#.*#. '/&',#")
    [ -n "$lines" ] || return 0
    for map in vendor/composer/autoload_classmap.php vendor/composer/autoload_static.php; do
        [ -f "$map" ] || continue
        printf '%s\n' "$lines" | grep -v -F -f - "$map" > "$map.next"
        mv "$map.next" "$map"
    done
}

# Writes the map from every class to its file, which reads all of them.
list_classes() {
    ! command -v composer > /dev/null 2>&1 || composer dump-autoload --quiet > /dev/null 2>&1 || :
}

# Has the agent images built in the background, so a sign-in or a first start finds them ready; a failed start only means
# they build when first needed.
build_agent_images() {
    php artisan agent-images:build > /dev/null 2>&1 || :
}

# Notifies the journal that the update status changed, so every open page shows it.
notify_update() {
    php artisan journal:update-reported > /dev/null 2>&1 || :
}

main "$@"
