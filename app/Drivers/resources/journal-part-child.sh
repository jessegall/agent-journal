#!/bin/sh
# Enters the reserved part scope on fd 9, drops to the agent's user and runs the admitted argument vector there:
#   journal-part-child <working folder> <output file or empty> <program> [argument...]
set -eu

main() {
    enter_scope
    run_command "$@"
}

enter_scope() {
    printf '%s\n' 0 > /proc/self/fd/9/cgroup.procs
    exec 9<&-
}

# The working folder and any output file are opened only after the drop, so the agent's own access decides them.
run_command() {
    exec /usr/bin/setpriv --reuid=10001 --regid=10001 --clear-groups \
        --bounding-set=-all --inh-caps=-all --ambient-caps=-all --no-new-privs \
        /usr/bin/env -i PATH=/usr/bin:/bin HOME=/home/agent \
        /bin/sh -c 'cd -- "$1" || exit 126; [ -z "$2" ] || exec > "$2"; shift 2; exec "$@"' \
        journal-part "$@"
}

main "$@"
