#!/bin/sh
# Fetches BRANCH of REMOTE into a repository of its own that no agent ever wrote in, and writes the commits the project
# lacks to BUNDLE. The settings in GIT_CONFIG_* may hold a key, so no Git command here works in the project: of SOURCE only
# the objects are read, so only commits after KNOWN are sent. Prints "unread-remote" when the remote could not be read.
set -eu

# Git asks the repository of borrowed objects which commits it has, by starting Git in it; true starts nothing there.
NO_BORROWED_REFS=core.alternateRefsCommand=true

main() {
    local clean
    clean=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX")
    if ! { make_clean_repository "$clean" && fetch_branch "$clean"; }; then
        echo 'unread-remote'
        return 0
    fi
    write_new_commits "$clean"
}

# An empty repository that finds the objects of the project beside its own, and none of its settings, attributes or hooks.
make_clean_repository() {
    git init --quiet --bare "$1" || return 1
    echo "$SOURCE/.git/objects" > "$1/objects/info/alternates"
    run_clean_git "$1" update-ref refs/known/start "$KNOWN"
}

fetch_branch() {
    timeout "${FETCH_SECONDS:-60}" git --git-dir="$1" -c core.commitGraph=false -c core.multiPackIndex=false \
        -c credential.helper= -c core.hooksPath=/dev/null -c gc.auto=0 -c "$NO_BORROWED_REFS" \
        fetch --quiet --no-tags -- "$REMOTE" "+refs/heads/$BRANCH:refs/heads/$BRANCH"
}

# Without a new commit there is nothing to write.
write_new_commits() {
    [ -n "$(run_clean_git "$1" rev-list --max-count=1 "refs/heads/$BRANCH" --not "$KNOWN")" ] || return 0
    run_clean_git "$1" bundle create --quiet "$BUNDLE" "refs/heads/$BRANCH" --not "$KNOWN"
}

run_clean_git() {
    local repository=$1
    shift
    env -i PATH="$PATH" HOME=/nonexistent git --git-dir="$repository" \
        -c core.commitGraph=false -c core.multiPackIndex=false -c "$NO_BORROWED_REFS" "$@"
}

export GIT_CONFIG_GLOBAL=/dev/null GIT_TERMINAL_PROMPT=0 GIT_ALLOW_PROTOCOL=https:http
main "$@"
