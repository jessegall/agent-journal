#!/bin/sh
# Keeps the reports of a development checkout, with the commit it points to as the newest version. An update migrates
# and writes that commit to .installed-commit, which restarts the services. A checkout of its own requests a release.
# Runs as a service of the development stack; UPDATER_ROUND=once runs one round.
set -eu

. "$(dirname "$0")/../../scripts/lib/update-status.sh"
. "$(dirname "$0")/../../scripts/lib/update-requests.sh"
. "$(dirname "$0")/../../scripts/lib/lock.sh"
. "$(dirname "$0")/../../resources/terminal/lib/texts.sh"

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
        if follows_project; then
            if [ "$newest" = "$installed" ]; then
                drop_taken . "$updates" request
                return
            fi
            if [ -n "${JOURNAL_RELEASES_FOLDER:-}" ]; then
                request_development_release "$updates" "$installed" "$newest"
            else
                drop_taken . "$updates" request
                refuse_development_update "$updates" "$installed" "$newest"
            fi
            return
        fi
        drop_taken . "$updates" request
        run_update "$updates" "$installed" "$newest"
    fi
}

# Reports that a checkout needs a folder for its versions before it can update.
refuse_development_update() {
    local started
    started=$(date +%s)
    print_text updates.development_needs_releases > "$1/last.log"
    write_status "$1" "$2" "$3" no failed build "$started" "$3" "$(date +%s)"
    notify_update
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

# Migrates the project's own files and reports the result.
run_update() {
    local updates=$1 installed=$2 newest=$3 started result=updated step=
    started=$(date +%s)
    write_status "$updates" "$installed" "$newest" yes running build "$started" "$newest"
    notify_update
    : > "$updates/last.log"
    write_status "$updates" "$installed" "$newest" yes running install "$started" "$newest"
    notify_update
    note_step 'requests wait' >> "$updates/last.log"
    hold_requests
    if migrate_database >> "$updates/last.log" 2>&1; then
        note_step 'new server' >> "$updates/last.log"
        restart_on "$newest"
        report_service_change "$installed" "$newest" "$updates" >> "$updates/last.log" 2>&1 || :
        installed=$newest
    else
        result=failed
        step=install
    fi
    release_requests
    note_step 'requests go on' >> "$updates/last.log"
    [ "$result" = failed ] || build_agent_images
    write_status "$updates" "$installed" "$newest" no "$result" "$step" "$started" "$newest" \
        "$(date +%s)" "" "$([ "$result" = updated ] && printf yes)"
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

# Refreshes the class map and migrates the database.
migrate_database() {
    note_step 'list of classes'
    list_classes
    note_step 'migrations'
    php artisan migrate --force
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
