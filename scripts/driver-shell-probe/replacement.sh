#!/bin/sh
# The command the probe's hook puts in place of the original: it leaves a marker when it runs.
set -eu

main() {
    touch "/probe/ran/replacement-$(date +%s%N)"
    echo "the replacement command ran"
}

main "$@"
