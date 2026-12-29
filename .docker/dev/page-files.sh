#!/bin/sh
# Builds the page files of a commit as a server's image does, for a journal that runs from a checkout of its own:
#   sh .docker/dev/page-files.sh build <commit>   puts them beside the served ones; it builds only what changed
#   sh .docker/dev/page-files.sh serve            has the journal serve them
set -eu

FOLDER=${PAGE_FILES_FOLDER:-/srv/journal/page-files}
# The project as the build sees it, with the packages it was last built with.
SOURCE=$FOLDER/source
BUILT=$SOURCE/public/build
# The commit the files were built from, and the public websocket key that is part of them.
BUILT_FROM=$FOLDER/built-from
BUILT_KEY=$FOLDER/built-key
# The files served by this checkout, one path on each line.
SERVED_FILES=$PWD/bootstrap/cache/served-page-files

main() {
    case "${1:-}" in
        build)
            is_built "$2" || build_files "$2"
            add_files
            ;;
        serve) serve_files ;;
        *) exit 64 ;;
    esac
}

# The record of what was built goes first, so a build that stops halfway is never served.
build_files() {
    rm -f "$BUILT_FROM"
    use_little_processor_time
    copy_sources "$1"
    install_npm_packages
    (cd "$SOURCE" && WAYFINDER_GENERATED=1 npm run build:frontend)
    printf '%s' "${VITE_REVERB_APP_KEY:-}" > "$BUILT_KEY"
    git rev-parse "$1" > "$BUILT_FROM"
}

# Runs Git with what the page files are built from as its last arguments: the frontend sources of
# .docker/app/Dockerfile.
with_sources() {
    git "$@" -- package.json package-lock.json 'vite*.ts' 'tsconfig*.json' resources/js resources/css resources/views \
        'domain/*/resources/js/*' ':!*.test.ts'
}

# Whether the files built last are those of the commit: nothing they are built from changed since.
is_built() {
    [ -f "$BUILT_FROM" ] && [ -f "$BUILT/manifest.json" ] || return 1
    [ "$(cat "$BUILT_KEY")" = "${VITE_REVERB_APP_KEY:-}" ] || return 1
    with_sources diff --quiet "$(cat "$BUILT_FROM")" "$1" 2> /dev/null &&
        git diff --quiet "$(cat "$BUILT_FROM")" "$1" -- composer.json composer.lock
}

# Everything started from here takes one processor at the lowest priority, so the journal and its agents keep the rest.
use_little_processor_time() {
    renice -n 19 -p $$ > /dev/null
    taskset -p -c 0 $$ > /dev/null
}

copy_sources() {
    mkdir -p "$SOURCE"
    find "$SOURCE" -mindepth 1 -maxdepth 1 ! -name node_modules -exec rm -rf {} +
    with_sources archive "$1" | tar -x -C "$SOURCE"
    copy_package_screens "$1"
}

# The screens and colours of the PHP packages: those of the checkout, or, when the commit names other packages, those
# installed for the build.
copy_package_screens() {
    if git diff --quiet HEAD "$1" -- composer.json composer.lock; then
        {
            find vendor -mindepth 3 -maxdepth 3 \( -name resources -o -name replaces \) -print0
            find vendor -mindepth 5 -maxdepth 5 -path 'vendor/*/*/domain/*/resources' -print0
        } | tar -c --null -T - | tar -x -C "$SOURCE"
        tar -c vendor/laravel/framework/src/Illuminate/Pagination/resources/views | tar -x -C "$SOURCE"
        return
    fi
    git archive "$1" -- composer.json composer.lock .docker/app/install-packages.sh | tar -x -C "$SOURCE"
    php artisan journal:github-key 2> /dev/null |
        (cd "$SOURCE" && sh .docker/app/install-packages.sh /dev/stdin --no-interaction --no-scripts --no-dev --quiet)
}

# Installs the npm packages when they were not installed from the lock as it stands.
install_npm_packages() {
    (
        cd "$SOURCE"
        ! cmp -s package-lock.json node_modules/.installed-lock || return 0
        npm ci --no-audit --no-fund
        cp package-lock.json node_modules/.installed-lock
    )
}

# Whether the journal serves the files built last.
is_served() {
    cmp -s "$BUILT/manifest.json" public/build/manifest.json
}

# Puts the built files beside the served ones, before any page asks for them. A page that is open finds the files it was
# loaded with for two days after others replaced them.
add_files() {
    ! is_served || return 0
    mkdir -p public/build
    [ ! -f "$SERVED_FILES" ] || (cd public/build && xargs touch -c < "$SERVED_FILES")
    find public/build -type f ! -name '*manifest.json' -mtime +1 -delete
    tar -c -C "$BUILT" --exclude='*manifest.json' . | tar -x -m -C public/build
}

# Replaces the lists of the files, which switches every page loaded from then on.
serve_files() {
    local list
    [ -f "$BUILT_FROM" ] || return 1
    if is_served; then
        [ -f "$SERVED_FILES" ] || record_served_files
        return $?
    fi
    for list in "$BUILT"/*manifest.json; do
        cp "$list" "public/build/${list##*/}.next"
        mv "public/build/${list##*/}.next" "public/build/${list##*/}"
    done
    record_served_files
}

# Records the filenames this checkout will keep available when the next version takes its place.
record_served_files() {
    mkdir -p "$(dirname "$SERVED_FILES")"
    (cd "$BUILT" && find . -type f ! -name '*manifest.json') > "$SERVED_FILES"
}

main "$@"
