#!/bin/sh
# Stands before git for the GitHub command line: it shows a remote at the journal's address as the one on GitHub it leads
# to, so the command line knows the repository. Every other command of git goes on as it is.
#   git [arguments...]
set -eu

GIT=${JOURNAL_REAL_GIT:-/usr/bin/git}

main() {
    local remotes
    case " $* " in
        *' remote -v '*) ;;
        *) exec "$GIT" "$@" ;;
    esac
    remotes=$("$GIT" "$@") || exit $?
    printf '%s\n' "$remotes" | sed 's#http://journal:54700/git/github/#https://github.com/#'
}

main "$@"
