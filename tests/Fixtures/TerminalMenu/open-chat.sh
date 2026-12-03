#!/bin/sh
# Opens the actual launcher in a linked folder.
set -u

main() {
    local folder=$1
    export JOURNAL_ORIGIN_FOLDER="$folder" JOURNAL_LINK_FOLDER="$folder"
    cd "$folder" || exit 1
    stty rows 26 cols 80
    exec sh "$JOURNAL_BUNDLE/launcher.sh" claude
}

main "$@"
