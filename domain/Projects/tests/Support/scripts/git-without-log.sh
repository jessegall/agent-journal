#!/bin/sh
# Git that cannot read a log, for a history Git cannot read; every other command runs the Git REAL_GIT names.
set -eu

main() {
    refuse_log "$@"
    exec "$REAL_GIT" "$@"
}

refuse_log() {
    case " $* " in
        *" log "*) exit 128 ;;
    esac
}

main "$@"
