#!/bin/sh
# Copies the allowed files of the repository checkout at FOLDER into the new folder TARGET for a check, and prints one
# line each, fields split by tabs: its head, each changed path with its Git status, the first and last line of each part
# changed since HEAD, each file copied with its sha256 and size, each file left out and why, then the result. .git,
# .journal, links and what lies behind one, the names in PRIVATE_FILES and files over MAX_FILE_BYTES or past
# MAX_TOTAL_BYTES stay out. When HEAD, the index or a copied file changes during the copy, the copy is emptied and the
# result is changing; a folder that is no repository is refused.
set -eu

main() {
    local folder=${FOLDER:?} target=${TARGET:?} before after
    mkdir -p "$target"
    cd "$folder"
    if ! git_plainly rev-parse --git-dir > /dev/null 2>&1; then
        printf 'result\tunsupported-source\n'
        return 0
    fi
    LISTED=$(mktemp "${TMPDIR:-/tmp}/listed.XXXXXX")
    trap 'rm -f "$LISTED"' EXIT
    before=$(state_of_checkout)
    printf 'head\t%s\n' "$(head_of_checkout)"
    git_plainly status --porcelain=v1 --untracked-files=all | sed 's/^\(..\) /change	\1	/' | leave_out_private_changes
    print_changed_lines
    copy_allowed "$target" > "$LISTED"
    cat "$LISTED"
    after=$(state_of_checkout)
    if [ "$before" != "$after" ] || ! copies_still_match "$target" < "$LISTED"; then
        find "$target" -mindepth 1 -delete
        printf 'result\tchanging\n'
        return 0
    fi
    printf 'result\tcaptured\n'
}

git_plainly() {
    git -c core.quotepath=off -c core.fsmonitor=false -c safe.directory='*' "$@"
}

head_of_checkout() {
    git_plainly rev-parse --verify --quiet 'HEAD^{commit}' 2> /dev/null || printf 'none'
}

# HEAD, the staged entries and the changed paths together: any change between two readings shows in it.
state_of_checkout() {
    head_of_checkout
    git_plainly ls-files --stage
    git_plainly status --porcelain=v1 --untracked-files=all
}

hash_of() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum -- "$1" | cut -d' ' -f1
    else
        shasum -a 256 -- "$1" | cut -d' ' -f1
    fi
}

# Whether the path is one no check may read: Git's or the journal's own, or a private file name in any folder.
is_private() {
    local name
    case "/$1/" in
        /.git/* | */.git/* | /.journal/* | */.journal/*) return 0 ;;
    esac
    name=${1##*/}
    printf '%s\n' "${PRIVATE_FILES:-}" | grep -qxF -- "$name"
}

# Whether the path is a link or lies behind one, which may lead out of the folder.
is_linked() {
    local rest=$1 seen=''
    while :; do
        seen=$seen${rest%%/*}
        [ ! -L "$seen" ] || return 0
        case $rest in
            */*) rest=${rest#*/} seen=$seen/ ;;
            *) return 1 ;;
        esac
    done
}

leave_out_private_changes() {
    local word state path
    while IFS='	' read -r word state path; do
        is_private "${path##* -> }" || printf '%s\t%s\t%s\n' "$word" "$state" "$path"
    done
}

# The first and last line of each part of a file that differs from HEAD, as it stands in the folder now; a part that was
# only taken away names the line before it. Programs the repository names for a diff are never run.
print_changed_lines() {
    local path
    [ "$(head_of_checkout)" != none ] || return 0
    git_plainly diff --name-only --no-ext-diff --no-textconv --diff-filter=d HEAD | while IFS= read -r path; do
        is_private "$path" || lines_of "$path"
    done
}

lines_of() {
    git_plainly --literal-pathspecs diff -U0 --no-color --no-ext-diff --no-textconv HEAD -- "$1" \
        | sed -n 's/^@@ -[0-9,]* +\([0-9,]*\) @@.*/\1/p' \
        | while IFS=, read -r first count; do
            count=${count:-1}
            [ "$count" -gt 0 ] || count=1
            [ "$first" -gt 0 ] || first=1
            printf 'lines\t%s\t%s\t%s\n' "$first" "$((first + count - 1))" "$1"
        done
}

list_paths() {
    { git_plainly ls-files --cached; git_plainly ls-files --others --exclude-standard; } | sort -u
}

# Copies each tracked or untracked file present in the folder, within the limits, and prints what it did.
copy_allowed() {
    local target=$1 total=0 limit=${MAX_FILE_BYTES:-1048576} all=${MAX_TOTAL_BYTES:-52428800} path bytes
    list_paths | while IFS= read -r path; do
        if is_private "$path"; then
            printf 'denied\tprivate\t%s\n' "$path"
            continue
        fi
        [ -f "$path" ] && ! is_linked "$path" || continue
        bytes=$(wc -c < "$path" | tr -d ' ')
        if [ "$bytes" -gt "$limit" ]; then
            printf 'denied\ttoo-large\t%s\n' "$path"
            continue
        fi
        total=$((total + bytes))
        if [ "$total" -gt "$all" ]; then
            printf 'denied\tover-total\t%s\n' "$path"
            continue
        fi
        mkdir -p "$target/$(dirname "$path")"
        cp -p -- "$path" "$target/$path"
        printf 'file\t%s\t%s\t%s\n' "$(hash_of "$target/$path")" "$bytes" "$path"
    done
}

# Whether every copied file still has, in the folder, the bytes its copy has.
copies_still_match() {
    local word hash bytes path
    while IFS='	' read -r word hash bytes path; do
        [ "$word" = file ] || continue
        [ -f "$path" ] && [ "$(hash_of "$path")" = "$hash" ] || return 1
    done
}

main "$@"
