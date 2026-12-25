#!/bin/sh
# Ends what no command that runs can have started in the container of an agent, and in those it started in the Docker of
# its project. The journal calls it every few minutes and reads the file `swept`, with a line for each program that was
# ended: the container, a bar, its minutes, a colon and its name.
#   journal-container-sweep <folder of the processes> <name of this container>
set -u

JOURNAL_BUNDLE=${JOURNAL_BUNDLE:-/usr/local/share/journal}
# The socket behind which the Docker of the project is, once something used it.
PROJECT_DOCKER=${PROJECT_DOCKER:-/run/project-docker/docker.sock}

. "$JOURNAL_BUNDLE/lib/end-programs.sh"
. "$JOURNAL_BUNDLE/lib/end-orphans.sh"
. "$JOURNAL_BUNDLE/lib/container-programs.sh"
. "$JOURNAL_BUNDLE/lib/sweep-containers.sh"

main() {
    local lock="$1/.sweep"
    mkdir -p "$1"
    # A sweep that broke off long ago holds back no other.
    [ -z "$(find "$lock" -prune -mmin +10 2> /dev/null)" ] || rmdir "$lock" 2> /dev/null
    mkdir "$lock" 2> /dev/null || return 0
    sh "$JOURNAL_BUNDLE/end-commands.sh" --left "$1" > /dev/null 2>&1
    {
        end_left_here "$2"
        [ ! -S "$PROJECT_DOCKER" ] || end_left_in_project "$(dirname "$1")"
    } >> "$1/swept"
    rmdir "$lock"
}

end_left_here() {
    # shellcheck disable=SC2046
    end_orphans no "$ALL_SECONDS" sweep:0 $(print_commands_here -) $(print_shells_here) |
        sed -n "s/^journal-swept=/$1|/p"
}

# Other agents of the project use the same Docker, each from a container of its own.
end_left_in_project() {
    local all run left
    all=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 0
    print_containers "$all" "label=$MACHINE_LABEL=$(uname -n)"
    end_left_in_containers "$1" "$all" | while read -r run left; do
        printf '%s\n' "$left"
    done
    rm -f -- "$all"
}

main "$@"
