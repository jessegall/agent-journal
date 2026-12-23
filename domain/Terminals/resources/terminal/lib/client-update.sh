# Renews the client this command runs on when the journal runs a newer commit and the user allows it: downloads that
# commit's release, installs it beside this one and starts its launcher. Anything that fails leaves the running client.

# Runs the newer client's launcher in place of this one, once the user allowed it. A journal may name only a newer commit
# of the branch this client was installed from: GitHub serves the commits of every fork at the same address.
renew_client() {
    local origin=$1 key=$2 commit repository branch work
    shift 2
    [ -z "${JOURNAL_CLIENT_RENEWED:-}" ] || return 0
    [ -f "$JOURNAL_BUNDLE/repository" ] || return 0
    commit=$(read_journal_commit "$origin" "$key") || return 0
    [ "$commit" != "${JOURNAL_BUNDLE##*/}" ] || return 0
    ! is_refused "$commit" && has_menu_terminal || return 0
    repository=$(cat "$JOURNAL_BUNDLE/repository")
    branch=$(cat "$JOURNAL_BUNDLE/branch" 2> /dev/null) || branch=
    work=$(mktemp -d) || return 0
    if ! fetch_history "$work" "$repository" "$branch"; then
        rm -rf -- "$work"
        print_text launcher.not_renewed >&2
        return 0
    fi
    if ! is_newer_on_branch "$work" "$commit"; then
        rm -rf -- "$work"
        refuse_commit "$commit"
        print_text launcher.renewal_refused >&2
        return 0
    fi
    # A no holds for this start alone: the next one asks again.
    if ! confirm_renewal "$origin"; then
        rm -rf -- "$work"
        return 0
    fi
    if install_commit "$work" "$commit" "$repository" "$branch"; then
        rm -rf -- "$work"
        remove_work_folder
        exec env JOURNAL_CLIENT_RENEWED=1 JOURNAL_BUNDLE="$(print_client_folder)/$commit" JOURNAL_TEXTS= \
            sh "$(print_client_folder)/$commit/launcher.sh" "$@"
    fi
    rm -rf -- "$work"
    print_text launcher.not_renewed >&2
    return 0
}

# Prints the commit the journal runs; fails when it does not answer with one.
read_journal_commit() {
    local commit
    require_safe_origin "$1"
    commit=$(printf 'header = "Authorization: Bearer %s"\n' "$2" |
        curl -q --config - --silent --fail --max-time 10 --max-filesize 4096 "$1/terminal/client" |
        jq -r '.commit // empty') || return 1
    case "$commit" in
        *[!0-9a-f]* | '') return 1 ;;
    esac
    [ "${#commit}" -eq 40 ] || return 1
    printf '%s\n' "$commit"
}

# Whether this commit was refused less than a day ago, because it is no newer one of the branch.
is_refused() {
    local note=$JOURNAL_BUNDLE/refused-commit
    [ "$(cat "$note" 2> /dev/null)" = "$1" ] && [ -n "$(find "$note" -mtime -1)" ]
}

refuse_commit() {
    printf '%s\n' "$1" > "$JOURNAL_BUNDLE/refused-commit"
}

# Fetches the commits of the branch into the folder, without their files.
fetch_history() {
    GIT_TERMINAL_PROMPT=0 git -c http.lowSpeedLimit=1000 -c http.lowSpeedTime=20 clone --quiet --bare --filter=tree:0 \
        --single-branch ${3:+--branch "$3"} -- "$2" "$1/history" 2> /dev/null
}

# Whether the commit lies on the fetched branch, after the commit of this client.
is_newer_on_branch() {
    GIT_NO_LAZY_FETCH=1 git -C "$1/history" merge-base --is-ancestor "${JOURNAL_BUNDLE##*/}" "$2" 2> /dev/null &&
        GIT_NO_LAZY_FETCH=1 git -C "$1/history" merge-base --is-ancestor "$2" HEAD 2> /dev/null
}

confirm_renewal() {
    local values status=0
    values=$(mktemp) || return 1
    jq -n --arg journal "$1" '{journal: $journal}' > "$values" &&
        run_screen "$JOURNAL_BUNDLE/offline/renew-client.json" "$values" < /dev/tty 2> /dev/tty || status=1
    rm -f -- "$values"
    return "$status"
}

# Downloads the commit's release into the folder and installs it as the client the command runs.
install_commit() {
    local work=$1 commit=$2 repository=$3 branch=$4
    curl -q --silent --fail --location --max-time 120 -o "$work/release.tar.gz" "$repository/archive/$commit.tar.gz" || return 1
    # The downloaded release brings the code that unpacks and installs it.
    mkdir -m 700 "$work/release" && tar -xzf "$work/release.tar.gz" --strip-components=1 -C "$work/release" || return 1
    . "$work/release/installer/lib/client.sh"
    install_client "$work/release" "$commit" "$repository" "$branch"
}
