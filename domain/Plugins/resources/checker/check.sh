#!/bin/sh
# Checks the snapshot at FOLDER and prints the report, or runs its arguments as the tool of a plugin. CHANGES_0 and so on
# hold the changed files, as JSON packed with gzip and base64. READS=files reads only the PHP files among them, READS=folders
# prints which folders to check. PROJECT names the project whose memory a check uses. REPORT names where the report of a
# check of the whole project stays. Exit code 0 is a complete report, 3 an incomplete one, any other none.
set -eu

main() {
    [ "${READS:-}" != folders ] || exec commandments "$@" "${FOLDER:?}"
    [ "$#" -eq 0 ] || exec /opt/checker/tool.sh "$@"

    . "$(dirname "$0")/lib/pieces.sh"
    [ -z "${CHANGES_0:-}" ] || print_pieces CHANGES | base64 -d | gunzip > /tmp/changes.json

    if [ "${READS:-project}" = files ]; then
        exec commandments check-source "${FOLDER:?}" --changes=/tmp/changes.json
    fi

    [ -z "${CHANGES_0:-}" ] || set -- --changes=/tmp/changes.json
    [ -z "${PROJECT:-}" ] || set -- "$@" --project="$PROJECT"
    if [ -n "${REPORT:-}" ] && [ -z "${CHANGES_0:-}" ]; then
        keep_report commandments check "${FOLDER:?}" "$@" --progress
    fi

    exec commandments check "${FOLDER:?}" "$@" --progress
}

# Runs the check, prints its report and leaves a complete one at REPORT for the tools of the plugin, then ends as it did.
keep_report() {
    local report code=0
    report=$(mktemp "$REPORT.XXXXXX")

    "$@" >"$report" || code=$?

    cat "$report"

    case $code in
        0 | 3) mv "$report" "$REPORT" ;;
        *) rm -f "$report" ;;
    esac

    exit "$code"
}

main "$@"
