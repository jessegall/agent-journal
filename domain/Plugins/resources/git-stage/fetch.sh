#!/bin/sh
# Fetches the one commit COMMIT of the https repository REPOSITORY, by the tag or branch REVISION when it is given, or the
# commit REVISION points at when COMMIT is empty, without a login, hooks, submodules, filters or redirects. It prints,
# fields split by tabs, commit and its full id, then the manifest and each file it names: file, its path and its bytes in
# base64. Then the result: staged; moved when REVISION points at another commit; refused
# with the reason and the path for a link, a submodule, a missing file or a package over MAX_FILES, MAX_FILE_BYTES or
# MAX_TOTAL_BYTES; unreachable when the fetch failed. Nothing is printed of a package that is refused.
set -eu

WORK=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX")

main() {
    local refusal fetched
    trap 'rm -rf "$WORK"' EXIT
    case "${REPOSITORY:?}" in
        https://*) ;;
        *)
            printf 'result\trefused\tnot-https\n'
            return 0
            ;;
    esac
    shut_out_credentials
    cd "$WORK"
    git_plainly init --quiet
    if ! fetch_commit > /dev/null 2>&1; then
        printf 'result\tunreachable\n'
        return 0
    fi
    fetched=$(git_plainly rev-parse --verify --quiet 'FETCH_HEAD^{commit}')
    COMMIT=${COMMIT:-$fetched}
    if [ "$fetched" != "$COMMIT" ]; then
        printf 'result\tmoved\n'
        return 0
    fi
    if ! list_files > "$WORK/files"; then
        printf 'result\trefused\tinvalid-manifest\n'
        return 0
    fi
    refusal=$(refusal_of_files < "$WORK/files")
    if [ -n "$refusal" ]; then
        printf 'result\trefused\t%s\n' "$refusal"
        return 0
    fi
    printf 'commit\t%s\n' "$COMMIT"
    print_files < "$WORK/files"
    printf 'result\tstaged\n'
}

# No helper, prompt, global setting or home of anyone may hand Git a login.
shut_out_credentials() {
    export HOME="$WORK" GIT_TERMINAL_PROMPT=0 GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null
    export GIT_ASKPASS=/bin/false SSH_ASKPASS=/bin/false
}

# Git with https as the only protocol, no redirect, no hook, no watcher, no credential helper and no submodule.
git_plainly() {
    git -c protocol.allow=never -c protocol.https.allow=always -c http.followRedirects=false \
        -c core.hooksPath=/dev/null -c core.fsmonitor=false -c credential.helper= -c core.quotepath=off \
        -c submodule.recurse=false -c fetch.recurseSubmodules=false "$@"
}

fetch_commit() {
    local wanted=${REVISION:-${COMMIT:?}}
    git_plainly fetch --quiet --depth 1 --no-tags --no-recurse-submodules -- "$REPOSITORY" "$wanted"
}

# The manifest, then each path its files field names.
list_files() {
    printf 'manifest.json\n'
    git_plainly cat-file blob "$COMMIT:manifest.json" | jq -r '(.files // [])[] | strings'
}

# Whether the path is a plain file of the commit: no link, no submodule, no folder.
is_plain_file() {
    local mode
    mode=$(git_plainly ls-tree --full-tree "$COMMIT" -- "$1" | cut -d ' ' -f 1)
    [ "$mode" = 100644 ] || [ "$mode" = 100755 ]
}

# Why the listed files cannot be staged and the path it is about; nothing when they can.
refusal_of_files() {
    local path count=0 total=0 bytes
    while IFS= read -r path; do
        case "$path" in
            '' | -* | /* | *..* | \"*)
                printf 'unsafe-path\t%s' "$path"
                return 0
                ;;
        esac
        if [ -z "$(git_plainly ls-tree --full-tree "$COMMIT" -- "$path")" ]; then
            printf 'missing-file\t%s' "$path"
            return 0
        fi
        if ! is_plain_file "$path"; then
            printf 'not-a-file\t%s' "$path"
            return 0
        fi
        bytes=$(git_plainly cat-file -s "$COMMIT:$path")
        count=$((count + 1))
        total=$((total + bytes))
        if [ "$count" -gt "${MAX_FILES:?}" ] || [ "$bytes" -gt "${MAX_FILE_BYTES:?}" ] \
            || [ "$total" -gt "${MAX_TOTAL_BYTES:?}" ]; then
            printf 'too-large\t%s' "$path"
            return 0
        fi
    done
}

print_files() {
    local path
    while IFS= read -r path; do
        printf 'file\t%s\t%s\n' "$path" "$(git_plainly cat-file blob "$COMMIT:$path" | base64 | tr -d '\n')"
    done
}

main "$@"
