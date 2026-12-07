#!/bin/sh
# Qualifies an owner-authorized scratch installation outside the normal test suite.
set -eu

main() {
    local request installer reservation instance generation
    [ "$#" -eq 2 ] || exit 64
    installer=$1
    request=$2
    case "$installer" in /*/install-host.sh) ;; *) exit 64 ;; esac
    case "$request" in /*) ;; *) exit 64 ;; esac
    require_scratch_project "$request"
    [ "$(sh "$installer" inspect "$request")" = fresh ] || exit 78
    reservation=$(sh "$installer" activate "$request")
    instance=$(cat "$reservation/instance")
    generation=$(cat "$instance/active")
    "$instance/policy/$generation/control.sh" wait "$reservation"
    "$instance/policy/$generation/qualify.sh" "$reservation"
}

require_scratch_project() {
    case "$(cat "$1/project")" in journal-suite-?*) ;; *) exit 78 ;; esac
    [ "$(cat "$1/native-qualification")" = authorized ] || exit 78
}

main "$@"
