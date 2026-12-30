#!/bin/sh
# Makes the checkout of a commit as the updater does, which keeps its own files private, and prints who may read a file.
set -eu

. "$JOURNAL_TEST_SOURCE/scripts/lib/development-release.sh"

git() {
    case "$*" in
        clone*) mkdir -p "$HOME/new" ;;
        *checkout*) echo "echo prepared" > "$HOME/new/prepare.sh" ;;
    esac
}

share_development_settings() { echo "APP_KEY=" > "$HOME/shared-settings"; }

prepare_release_packages() { :; }

candidate_compose() { :; }

main() {
    umask 077
    prepare_development_checkout "$HOME/old" "$HOME/new" "$1"
    ls -l "$HOME/new/prepare.sh" "$HOME/shared-settings" | cut -c1-10
    umask
}

main 1111111111111111111111111111111111111111
