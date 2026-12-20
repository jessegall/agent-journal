#!/bin/sh
# Runs the Git work the container was started for, by MODE: clone a repository into the volume, push the volume's
#   repository to its new remote, or make that remote its origin.
set -eu

main() {
    case "$MODE" in
        clone) exec /opt/git-clone/clone.sh ;;
        push) exec /opt/git-clone/push.sh ;;
        follow) exec /opt/git-clone/follow.sh ;;
    esac
    echo "No Git work is named $MODE." >&2
    exit 1
}

main "$@"
