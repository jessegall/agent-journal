#!/bin/sh
# Runs a command in the place of this script, behind the programs of the user, so their editor stays quick while agents
# work; what the command starts gives way too:
#   sh give-way.sh <command> [argument ...]
set -u

main() {
    # A look at the state of a project then never holds the index the user's editor needs.
    export GIT_OPTIONAL_LOCKS=0
    # On a Mac a program keeps its own place whatever nice says. This one still uses every core nobody else wants; the
    # places below it are many times slower.
    [ ! -x /usr/sbin/taskpolicy ] || exec /usr/sbin/taskpolicy -c utility "$@"
    ! run_in_slice true > /dev/null 2>&1 || run_in_slice "$@"
    # The system shares the processor by session, so the whole session gives way.
    { echo 10 > /proc/self/autogroup; } 2> /dev/null || :
    exec nice -n 10 "$@"
}

# Runs it among the work that gives way to the applications of the user, on a Linux with systemd. It leaves the words of
# the command as they are, which only a systemd that knows this option does.
run_in_slice() {
    if [ "$*" = true ]; then
        systemd-run --user --scope --quiet --collect --expand-environment=no --slice=background.slice true
        return
    fi
    exec systemd-run --user --scope --quiet --collect --expand-environment=no --slice=background.slice "$@"
}

main "$@"
