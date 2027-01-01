#!/bin/sh
# Chooses where the journal of this development folder takes its code from, and starts its services again on that:
#   sh .docker/dev/run-from.sh checkout [folder]   a checkout of its own with one folder for each installed commit
#   sh .docker/dev/run-from.sh local               the files of this folder, as they are now
set -eu

project=$(cd "$(dirname "$0")/../.." && pwd -P)
. "$project/scripts/lib/development-release.sh"
. "$project/scripts/lib/settings.sh"
. "$project/scripts/lib/random.sh"
. "$project/scripts/lib/artifact-viewer.sh"
. "$project/scripts/lib/ports.sh"
. "$project/scripts/lib/demos.sh"
. "$project/scripts/lib/installation.sh"

main() {
    local folder releases checkout before
    folder=${2:-$HOME/.local/share/journal/running/$(basename "$project")}
    cd "$project"
    before=$(read_setting JOURNAL_SOURCE_FOLDER) || return 1
    case "${1:-}" in
        checkout)
            releases=$folder.releases
            mkdir -p "$releases/.web"
            checkout=$(development_checkout "$folder" "$releases") || return 1
            prepare_checkout "$project" "$checkout" "${JOURNAL_CHECKOUT_BRANCH:-version-6}"
            share_development_settings
            ln -sf /app/storage/installation/development/.env "$checkout/.env"
            cp -Rp "$project/.docker/web/." "$releases/.web/"
            build_page_files "$project" "$checkout"
            write_development_checkout "$checkout" "$releases"
            mkdir -p storage/installation/reports storage/installation/requests
            cat "$checkout/.installed-commit" > storage/installation/reports/development-current
            stop_vite "$project" "$checkout"
            ;;
        local) write_development_checkout "" "" ;;
        *) show_usage "$0" ;;
    esac
    cd "$project"
    if [ "$1" = checkout ] && [ -n "$before" ] && [ -n "$(docker compose ps --quiet --status running app)" ]; then
        # The pages go on: the next update starts the new server beside this one and moves the other services.
        docker compose up --detach --no-deps updater
        return
    fi
    keep_installation_id
    prepare_demo_sockets docker compose
    docker compose up --detach --remove-orphans
}

# Uses an existing development checkout or chooses the release directory for the first one.
development_checkout() {
    local active commit
    active=$(read_setting JOURNAL_SOURCE_FOLDER) || return 1
    if [ -n "$active" ] && [ -d "$active/.git" ]; then
        printf '%s\n' "$active"
    elif [ -d "$1/.git" ]; then
        printf '%s\n' "$1"
    else
        commit=$(git rev-parse --verify "refs/heads/${JOURNAL_CHECKOUT_BRANCH:-version-6}") || return 1
        printf '%s\n' "$2/$commit"
    fi
}

show_usage() {
    sed -n '2,4s/^# *//p' "$1" >&2
    exit 64
}

# Makes the checkout beside the project once: its own clone on the tip of the branch, with the packages the project has,
# so nothing is installed again, and the project's settings.
prepare_checkout() {
    local project=$1 folder=$2 branch=$3
    if [ ! -d "$folder/.git" ]; then
        mkdir -p "$(dirname "$folder")"
        git clone --quiet --branch "$branch" "$project" "$folder"
        git -C "$folder" checkout --quiet --detach
        copy_release_files "$project/vendor" "$folder/vendor"
    fi
    [ -f "$folder/.installed-commit" ] || git -C "$folder" rev-parse HEAD > "$folder/.installed-commit"
}

# Builds the page files of the checkout and puts them in it, before anything of the running journal changes.
build_page_files() {
    cd "$1"
    JOURNAL_SOURCE_FOLDER=$2 docker compose run --rm --no-deps updater \
        sh -c 'sh .docker/dev/page-files.sh build HEAD && sh .docker/dev/page-files.sh serve'
}

# Stops Vite's service, which a checkout of its own does without, and removes the file that sends its pages there.
stop_vite() {
    cd "$1"
    docker compose rm --stop --force --volumes vite
    rm -f "$2/public/hot"
}

main "$@"
