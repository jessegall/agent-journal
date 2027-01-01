#!/bin/sh
# Does a development update on from where its new checkout stands, with that checkout's own scripts. Run from the
# journal's folder: sh <new checkout>/scripts/development-release.sh <reports folder> <work folder> <request>
set -eu

main() {
    local scripts library
    scripts=$(cd "$(dirname "$0")" && pwd)
    for library in settings random ports artifact-viewer demos dumps github-key lock cluster-journal rolling-release \
        update-status build image-inputs ready-images program-sources connected-services jq development-release; do
        . "$scripts/lib/$library.sh"
    done
    . "$scripts/../resources/terminal/lib/texts.sh"
    JOURNAL_TEXTS=$scripts/../resources/terminal/texts.tsv
    JOURNAL_SCRIPTS_FOLDER=$scripts
    RUNS_CHECKOUT_SCRIPTS=yes
    run_development_release "$@"
}

main "$@"
