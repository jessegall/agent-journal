#!/bin/sh
# Keeps the updates folder of a development checkout as the host updater keeps an installation's, with the commit the
# checkout points to as the newest version. An update migrates and writes that commit to .installed-commit, which
# restarts the services. A journal that runs from a checkout of its own follows a branch of the project in
# JOURNAL_PROJECT_REPOSITORY, and an update moves the checkout there first. Runs as a service of the development stack;
# UPDATER_ROUND=once runs one round.
set -eu

. "$(dirname "$0")/../../scripts/lib/update-status.sh"

main() {
    local updates
    updates=${JOURNAL_UPDATES_FOLDER:-storage/installation/updates}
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
    installed=$(read_installed_commit)
    known=$(read_status_value "$updates" newest)
    newest=$(read_checkout_commit "$known")
    write_status "$updates" "$installed" "$newest" no "$(read_status_value "$updates" result)" \
        "$(read_status_value "$updates" step)" "$(read_status_value "$updates" started)" \
        "$(read_status_value "$updates" target)" "$(read_status_value "$updates" finished)"
    [ "$newest" = "$known" ] || notify_update
    if [ -f "$updates/request" ]; then
        rm -f -- "$updates/request"
        run_update "$updates" "$installed" "$newest"
    fi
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

# Puts the checkout on the commit, with the PHP packages it asks for; Vite's service installs its own. A checkout that
# does not follow the project is on its commit already.
move_checkout() {
    local before
    follows_project || return 0
    before=$(git rev-parse HEAD) || return 1
    git cat-file -e "$1^{commit}" 2> /dev/null || git fetch --quiet "$JOURNAL_PROJECT_REPOSITORY" "$1" || return 1
    git checkout --quiet --force --detach "$1" || return 1
    git diff --quiet "$before" "$1" -- composer.lock || composer install --no-interaction --quiet
}

# Moves a checkout of its own to the commit, refreshes the class map and migrates the database, with what it prints kept
# for the settings, and on success writes the commit as installed; a checkout that moved goes back when that fails.
run_update() {
    local updates=$1 installed=$2 newest=$3 started result=updated step= before
    before=$(git rev-parse HEAD 2> /dev/null) || before=
    started=$(date +%s)
    write_status "$updates" "$installed" "$newest" yes running install "$started" "$newest"
    notify_update
    if move_checkout "$newest" > "$updates/last.log" 2>&1 && migrate_database >> "$updates/last.log" 2>&1; then
        printf '%s\n' "$newest" > .installed-commit
        installed=$newest
        build_agent_images
    else
        result=failed
        step=install
        ! follows_project || [ -z "$before" ] || move_checkout "$before" >> "$updates/last.log" 2>&1 || :
    fi
    write_status "$updates" "$installed" "$newest" no "$result" "$step" "$started" "$newest" "$(date +%s)"
    notify_update
}

# A new domain brings a namespace of its own: the class map learns it before the journal boots to migrate.
migrate_database() {
    ! command -v composer > /dev/null 2>&1 || composer dump-autoload --quiet > /dev/null 2>&1 || :
    php artisan migrate --force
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
