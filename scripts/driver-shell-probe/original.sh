#!/bin/sh
# The command the probe asks the model to run: it leaves a marker when it runs.
set -eu

main() {
    touch "/probe/ran/original-$(date +%s%N)"
    echo "the original command ran"
}

main "$@"
