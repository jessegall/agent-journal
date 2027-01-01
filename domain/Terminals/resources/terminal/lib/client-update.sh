# Renews the client this command runs on. Once the user chose Always for the address, the files come from the journal
# itself. Otherwise the user is asked when the journal runs a newer commit, and that commit's release is downloaded and
# installed beside this one. Anything that fails leaves the running client.

# Runs the newer client's launcher in place of this one, once the user allowed it. A journal may name only a newer commit
# of the branch this client was installed from: GitHub serves the commits of every fork at the same address.
renew_client() {
    local origin=$1 key=$2 commit repository branch work
    shift 2
    [ -z "${JOURNAL_CLIENT_RENEWED:-}" ] || return 0
    [ -f "$JOURNAL_BUNDLE/repository" ] || return 0
    if updates_by_itself "$origin"; then
        run_newest_files "$origin" "$key" "$@"
        return 0
    fi
    commit=$(read_journal_commit "$origin" "$key") || return 0
    [ "$commit" != "${JOURNAL_BUNDLE##*/}" ] || return 0
    ! is_refused "$commit" && has_menu_terminal || return 0
    repository=$(cat "$JOURNAL_BUNDLE/repository")
    branch=$(cat "$JOURNAL_BUNDLE/branch" 2> /dev/null) || branch=
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 0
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
    if updates_by_itself "$origin"; then
        rm -rf -- "$work"
        run_newest_files "$origin" "$key" "$@"
        return 0
    fi
    if install_commit "$work" "$commit" "$repository" "$branch"; then
        rm -rf -- "$work"
        remove_work_folder
        run_client "$(print_client_folder)/$commit" "$@"
    fi
    rm -rf -- "$work"
    print_text launcher.not_renewed >&2
    return 0
}

# Fetches the files the journal has now when the newest here differ, and runs the newest there are; without an answer
# this client goes on: run_newest_files <origin> <key> [driver words...]
run_newest_files() {
    local origin=$1 key=$2 digest newest
    shift 2
    digest=$(read_journal_client "$origin" "$key" digest) || digest=
    newest=$(print_newest_client "$origin" "$JOURNAL_BUNDLE") || newest=$JOURNAL_BUNDLE
    if is_client_digest "$digest" && [ "$(print_client_digest "$newest")" != "$digest" ]; then
        fetch_client "$origin" "$key" "$origin/terminal/client/files" "$digest" "$JOURNAL_BUNDLE" || :
        [ -z "$(print_update_failure "$origin")" ] || print_text launcher.not_renewed >&2
        newest=$(print_newest_client "$origin" "$JOURNAL_BUNDLE") || return 0
    fi
    [ "$newest" != "$JOURNAL_BUNDLE" ] && [ -f "$newest/launcher.sh" ] || return 0
    remove_work_folder
    run_client "$newest" "$@"
}

# Runs the launcher of another client in place of this one: run_client <client> [driver words...]
run_client() {
    JOURNAL_CLIENT_RENEWED=1
    JOURNAL_BUNDLE=$1
    JOURNAL_TEXTS=
    export JOURNAL_CLIENT_RENEWED JOURNAL_BUNDLE JOURNAL_TEXTS
    shift
    exec sh "$JOURNAL_BUNDLE/launcher.sh" "$@"
}

# Prints what the journal says of its client under the name, the commit it runs or the digest of its files:
# read_journal_client <origin> <key> <name>
read_journal_client() {
    require_safe_origin "$1"
    send_signed "$2" --fail --max-time 10 --max-filesize 4096 "$1/terminal/client" |
        HOME=/dev/null jq -r --arg name "$3" '.[$name] // empty'
}

# Prints the commit the journal runs; fails when it does not answer with one.
read_journal_commit() {
    local commit
    commit=$(read_journal_client "$1" "$2" commit) || return 1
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

# Asks whether to renew; the answer Always is kept on this machine, for this address alone.
confirm_renewal() {
    local values status=0 UPDATES_ORIGIN=$1
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    HOME=/dev/null jq -n --arg journal "$1" '{journal: $journal}' > "$values" &&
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
