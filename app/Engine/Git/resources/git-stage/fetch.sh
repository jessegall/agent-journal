#!/bin/sh
# Lists the tags or the newest refs of an HTTPS repository or fetches one commit, without hooks, submodules or redirects. It signs in only
# with GIT_CONFIG_*, which may lead Git to the journal's relay. It prints tab-separated tags or a commit with its files,
# then the result; MODE=tree takes the folders of a package, else what the manifest names.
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
    if [ "${LIST_TAGS:-}" = yes ]; then
        list_tags
        return
    fi
    if [ "${LIST_NEWEST:-}" = yes ]; then
        list_newest
        return
    fi
    git_plainly init --quiet
    if [ "${MODE:-}" = tree ]; then
        REVISION=${REVISION:-${COMMIT:-HEAD}}
    fi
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
    if [ "${MODE:-}" = tree ]; then
        print_tree
        return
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

# The plain files of the folders of a package, or why they cannot be read.
print_tree() {
    local refusal
    git_plainly ls-tree -r -l --full-tree "$COMMIT" > "$WORK/tree"
    refusal=$(refusal_of_tree < "$WORK/tree")
    if [ -n "$refusal" ]; then
        printf 'result\trefused\t%s\n' "$refusal"
        return 0
    fi
    printf 'commit\t%s\n' "$COMMIT"
    print_files < "$WORK/files"
    printf 'result\tstaged\n'
}

# Writes the paths to print, and says why they cannot be read; nothing when they can. A path with a character Git
# quotes is refused, and so is a link or a submodule.
refusal_of_tree() {
    local line meta path mode size tab count=0 total=0
    tab=$(printf '\t')
    : > "$WORK/files"
    while IFS= read -r line; do
        meta=${line%%"$tab"*}
        path=${line#*"$tab"}
        is_kept "${path#\"}" || continue
        case "$path" in
            \"*)
                printf 'unsafe-path\t%s' "$path"
                return 0
                ;;
        esac
        mode=${meta%% *}
        case "$mode" in
            100644 | 100755) ;;
            *)
                printf 'not-a-file\t%s' "$path"
                return 0
                ;;
        esac
        size=${meta##* }
        count=$((count + 1))
        total=$((total + size))
        if [ "$count" -gt "${MAX_FILES:?}" ] || [ "$total" -gt "${MAX_TOTAL_BYTES:?}" ]; then
            printf 'too-large\t%s' "$path"
            return 0
        fi
        printf '%s\n' "$path" >> "$WORK/files"
    done
}

# Whether the path belongs to a package: its manifest, its folders and the texts about it, but the tests of a domain. The
# screens it wants to replace come along too, so the look at it can refuse them.
is_kept() {
    case "$1" in
        domain/*/tests | domain/*/tests/*) return 1 ;;
        composer.json | src | src/* | domain | domain/* | lang | lang/* | config | config/* | database | database/*) return 0 ;;
        resources | resources/* | routes | routes/* | replaces | replaces/* | screenshots/*) return 0 ;;
        */*) return 1 ;;
        README* | CHANGELOG* | LICENSE*) return 0 ;;
    esac
    return 1
}

# Reads tags and their peeled commits, stopping at the output limit; an incomplete list is refused.
list_tags() {
    {
        if git_plainly ls-remote --tags -- "$REPOSITORY" 2> /dev/null; then
            printf 'result\ttags\n'
        fi
    } | head -c 1048576
}

# Reads the commit of BRANCH_REF, or else of the default branch, with every tag, in one question to the server.
list_newest() {
    {
        if git_plainly ls-remote -- "$REPOSITORY" "${BRANCH_REF:-HEAD}" 'refs/tags/*' 2> /dev/null; then
            printf 'result\trefs\n'
        fi
    } | head -c 1048576
}

# No credential program, prompt, global setting or home of anyone may hand Git a login.
shut_out_credentials() {
    export HOME="$WORK" GIT_TERMINAL_PROMPT=0 GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null
    export GIT_ASKPASS=/bin/false SSH_ASKPASS=/bin/false
}

# Git with https as the only protocol, and http for the relay it is told of in GIT_CONFIG_*; no redirect, no hook, no
# watcher, no credential program and no submodule.
git_plainly() {
    local http=never
    [ -z "${GIT_CONFIG_COUNT:-}" ] || http=always
    git -c protocol.allow=never -c protocol.https.allow=always -c "protocol.http.allow=$http" \
        -c http.followRedirects=false \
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
    git_plainly cat-file blob "$COMMIT:manifest.json" | HOME=/dev/null jq -r '(.files // [])[] | strings'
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
