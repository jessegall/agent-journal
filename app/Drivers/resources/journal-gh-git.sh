#!/bin/sh
# Stands before git for the GitHub command line: it shows a remote at the journal's address as the one on GitHub it leads
# to, so the command line knows the repository, and gives a fetch the login of the journal.
#   git [arguments...]
set -eu

GIT=${JOURNAL_REAL_GIT:-/usr/bin/git}

# The login git has for the journal's address, which the image sets for every other use of git too.
LOGIN=credential.http://journal:54700.helper=/usr/local/bin/journal-git-credential

main() {
    local remotes
    case " $* " in
        *' remote -v '*) ;;
        *' credential.helper= '*) run_with_login "$@" ;;
        *) exec "$GIT" "$@" ;;
    esac
    remotes=$("$GIT" "$@") || exit $?
    printf '%s\n' "$remotes" | sed 's#http://journal:54700/git/github/#https://github.com/#'
}

# Puts the login behind the settings before the command: the command line empties the list of logins there, to use only
# its own, which knows nothing of the journal.
run_with_login() {
    local left=$# is_set=no
    while [ "$left" -gt 0 ]; do
        case "$is_set$1" in
            no-c | no-C)
                set -- "$@" "$1" "$2"
                shift 2
                left=$((left - 2))
                continue
                ;;
            no*)
                set -- "$@" -c "$LOGIN"
                is_set=yes
                ;;
        esac
        set -- "$@" "$1"
        shift
        left=$((left - 1))
    done
    exec "$GIT" "$@"
}

main "$@"
