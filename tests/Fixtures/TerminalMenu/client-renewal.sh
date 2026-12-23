#!/bin/sh
# Loads the launcher's functions beside an installed client, puts a mock curl in front that plays the journal and
# its release archive, and runs the renewal that STEP names against a real repository with a main branch and another one.
# Writes what happened to files in the home folder.
set -u

# Commits before this client's, this client's, a newer one, and one of another branch.
make_repository() {
    REPOSITORY=$HOME/repository
    git init --quiet --initial-branch main "$REPOSITORY"
    EARLIER_COMMIT=$(add_commit earlier)
    OLD_COMMIT=$(add_commit old)
    NEW_COMMIT=$(add_commit new)
    git -C "$REPOSITORY" checkout --quiet -b other
    OTHER_COMMIT=$(add_commit other)
    git -C "$REPOSITORY" checkout --quiet main
    printf '%s\n' "$OLD_COMMIT" > "$HOME/old-commit"
    printf '%s\n' "$NEW_COMMIT" > "$HOME/new-commit"
}

add_commit() {
    git -C "$REPOSITORY" -c user.name=Test -c user.email=test@example.test commit --quiet --allow-empty -m "$1"
    git -C "$REPOSITORY" rev-parse HEAD
}

install_old_client() {
    XDG_DATA_HOME=$HOME/data
    export XDG_DATA_HOME
    JOURNAL_BUNDLE=$XDG_DATA_HOME/journal/$OLD_COMMIT
    JOURNAL_SERVER_FOLDER=$HOME/server
    JOURNAL_PROJECT_ROOT=$HOME/project
    export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT
    mkdir -p "$JOURNAL_BUNDLE" "$HOME/project" "$HOME/server"
    # shellcheck disable=SC1091
    . "$RELEASE/installer/lib/client.sh"
    copy_client_files "$RELEASE" "$JOURNAL_BUNDLE"
    printf '%s\n' "$REPOSITORY" > "$JOURNAL_BUNDLE/repository"
    printf '%s\n' main > "$JOURNAL_BUNDLE/branch"
    printf '%s\n' "$OLD_COMMIT" > "$XDG_DATA_HOME/journal/current"
    # The launcher without its last line, which would start it.
    sed '$d' "$JOURNAL_BUNDLE/launcher.sh" > "$HOME/launcher-functions.sh"
    # shellcheck disable=SC1091
    . "$HOME/launcher-functions.sh"
}

# A user at a terminal who gives the answer; each question is noted.
answer_with() {
    ANSWER=$1
    has_menu_terminal() { return 0; }
    confirm_renewal() {
        printf 'asked\n' >> "$HOME/asked"
        return "$ANSWER"
    }
}

# A curl that answers the journal's commit and serves the archive when there is one.
mock_curl() {
    mkdir -p "$HOME/bin"
    # The world's bin links the real curl: replace the link, never write through it.
    rm -f "$HOME/bin/curl"
    cat > "$HOME/bin/curl" <<'CURL'
#!/bin/sh
for last; do :; done
printf '%s\n' "$last" >> "$HOME/curl-calls"
case "$last" in
    */terminal/client) printf '{"commit":"%s"}\n' "$JOURNAL_COMMIT" ;;
    */archive/*.tar.gz)
        [ -f "$HOME/archive.tar.gz" ] || exit 22
        while [ "$#" -gt 0 ]; do
            [ "$1" != -o ] || cp "$HOME/archive.tar.gz" "$2"
            shift
        done
        ;;
    *) exit 22 ;;
esac
CURL
    chmod +x "$HOME/bin/curl"
    PATH=$HOME/bin:$PATH
    export PATH
}

# A release whose launcher records the bundle and the arguments it runs with.
make_archive() {
    local top=$HOME/pack/journal-main
    mkdir -p "$top/installer/lib"
    cp "$RELEASE/installer/lib/client.sh" "$top/installer/lib/client.sh"
    printf 'launcher.sh\tlauncher.sh\nrun-newest.sh\trun-newest.sh\n' > "$top/installer/client-files.txt"
    cp "$RELEASE/domain/Terminals/resources/terminal/run-newest.sh" "$top/run-newest.sh"
    printf '#!/bin/sh\nprintf "%%s %%s\\n" "$JOURNAL_BUNDLE" "$*" > "$HOME/ran"\n' > "$top/launcher.sh"
    tar -czf "$HOME/archive.tar.gz" -C "$HOME/pack" journal-main
}

run_renewal() {
    JOURNAL_COMMIT=$1
    export JOURNAL_COMMIT HOME
    renew_client http://127.0.0.1:1 key one two 2> "$HOME/stderr"
    printf 'continued\n' > "$HOME/continued"
}

newer() {
    make_archive
    run_renewal "$NEW_COMMIT"
}

same() {
    make_archive
    run_renewal "$OLD_COMMIT"
}

failed() {
    run_renewal "$NEW_COMMIT"
}

older() {
    make_archive
    run_renewal "$EARLIER_COMMIT"
}

other_branch() {
    make_archive
    run_renewal "$OTHER_COMMIT"
}

# The second start on the same day is no reason to ask again.
declined() {
    make_archive
    answer_with 1
    run_renewal "$NEW_COMMIT"
    run_renewal "$NEW_COMMIT"
}

without_terminal() {
    make_archive
    has_menu_terminal() { return 1; }
    run_renewal "$NEW_COMMIT"
}

make_repository
install_old_client
answer_with 0
mock_curl
"$STEP"
