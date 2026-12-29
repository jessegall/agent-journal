#!/bin/sh
# Runs the attack on an artifact from a checkout's root in mcr.microsoft.com/playwright:v1.66.0-noble, on the host network.
# Needs JOURNAL_URL, JOURNAL_EMAIL, JOURNAL_PASSWORD and Artifacts on; JOURNAL_SECOND, _EMAIL and _PASSWORD try a share.
# JOURNAL_BACKUP_CODE signs in too, BROWSERS narrows the run, and the table is written to RESULTS/table.md.
set -eu

PLAYWRIGHT_VERSION=1.66.0

# Puts the walk beside the Playwright of the image's version, leaving the checkout as it is.
prepare_walk() {
    local into="$1"
    mkdir -p "$into/tools"
    cp -R tools/artifact-lock-walk tools/walk-session "$into/tools/"
    printf '{"type":"module"}\n' > "$into/package.json"
    (cd "$into" && npm install --no-audit --no-fund --no-save "playwright@$PLAYWRIGHT_VERSION")
}

main() {
    local work results status
    results="${RESULTS:-$PWD/lock-walk-results}"
    work=$(mktemp -d)
    prepare_walk "$work"
    status=0
    (cd "$work" && RESULTS="$results" node --experimental-strip-types tools/artifact-lock-walk/walk.ts) || status=$?
    rm -rf "$work"
    return "$status"
}

main "$@"
