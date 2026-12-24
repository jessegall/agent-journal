#!/bin/sh
# Chooses where the journal of this development folder takes its code from, and starts its services again on that:
#   sh .docker/dev/run-from.sh checkout [folder]   a checkout of its own on the newest commit; an update moves it
#   sh .docker/dev/run-from.sh local               the files of this folder, as they are now
# What the journal stores stays where it is.
set -eu

main() {
    local project folder
    project=$(cd "$(dirname "$0")/../.." && pwd -P)
    folder=${2:-$HOME/.local/share/journal/running/$(basename "$project")}
    case "${1:-}" in
        checkout)
            prepare_checkout "$project" "$folder" "${JOURNAL_CHECKOUT_BRANCH:-version-6}"
            build_page_files "$project" "$folder"
            write_source_folder "$project" "$folder"
            stop_vite "$project" "$folder"
            ;;
        local) write_source_folder "$project" "" ;;
        *) show_usage "$0" ;;
    esac
    cd "$project"
    docker compose up --detach --remove-orphans
}

show_usage() {
    sed -n '2,5s/^# *//p' "$1" >&2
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
        cp -Rp "$project/vendor" "$folder/vendor"
    fi
    [ -f "$folder/.installed-commit" ] || cp -p "$project/.installed-commit" "$folder/.installed-commit"
    cp -p "$project/.env" "$folder/.env"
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
    docker compose rm --stop --force vite
    rm -f "$2/public/hot"
}

# Writes the folder the services take the code from in the project's settings; without one they take the project's own.
write_source_folder() {
    local settings=$1/.env rest
    rest=$(grep -v '^JOURNAL_SOURCE_FOLDER=' "$settings" || :)
    cp -p "$settings" "$settings.next"
    printf '%s\n' "$rest" > "$settings.next"
    [ -z "$2" ] || printf 'JOURNAL_SOURCE_FOLDER=%s\n' "$2" >> "$settings.next"
    mv "$settings.next" "$settings"
}

main "$@"
