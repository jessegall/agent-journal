# Renews the client this command runs on when the journal runs a newer commit: downloads that commit's release,
# installs it beside this one and starts its launcher. Anything that fails leaves the running client as it is.

# Runs the newer client's launcher in place of this one when the journal's commit is not this client's.
renew_client() {
    local origin=$1 key=$2 commit repository branch work
    shift 2
    [ -z "${JOURNAL_CLIENT_RENEWED:-}" ] || return 0
    [ -f "$JOURNAL_BUNDLE/repository" ] || return 0
    commit=$(read_journal_commit "$origin" "$key") || return 0
    [ "$commit" != "${JOURNAL_BUNDLE##*/}" ] || return 0
    repository=$(cat "$JOURNAL_BUNDLE/repository")
    branch=$(cat "$JOURNAL_BUNDLE/branch" 2> /dev/null) || branch=
    work=$(mktemp -d) || return 0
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

# Downloads the commit's release into the folder and installs it as the client the command runs.
install_commit() {
    local work=$1 commit=$2 repository=$3 branch=$4
    curl -q --silent --fail --location --max-time 120 -o "$work/release.tar.gz" "$repository/archive/$commit.tar.gz" || return 1
    # The downloaded release brings the code that unpacks and installs it.
    mkdir -m 700 "$work/release" && tar -xzf "$work/release.tar.gz" --strip-components=1 -C "$work/release" || return 1
    . "$work/release/installer/lib/client.sh"
    install_client "$work/release" "$commit" "$repository" "$branch"
}
