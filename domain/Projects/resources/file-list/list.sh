#!/bin/sh
# Lists the files of the folder at FOLDER for a transfer, one line each, fields split by tabs: head <commit or none>,
# file <tracked|untracked> <mode> <blob> <bytes> <path>, unsupported <path>, and base <mode> <blob> <path> per file of
# the commit BASE, or base-missing <commit> when the folder's Git does not hold it. .git, .journal and the programs'
# private files, one name to a line in PRIVATE_FILES, stay out.
set -eu

main() {
    local folder=${FOLDER:-.}
    cd "$folder"
    ENTRIES=$(mktemp)
    trap 'rm -f "$ENTRIES"' EXIT
    print_head
    list_entries > "$ENTRIES"
    print_files < "$ENTRIES"
    print_unsupported
    print_base "${BASE:-}"
}

git_plainly() {
    git -c core.quotepath=off -c core.fsmonitor=false -c safe.directory='*' "$@"
}

is_repository() {
    git_plainly rev-parse --git-dir > /dev/null 2>&1
}

print_head() {
    local head
    head=$(git_plainly rev-parse --verify --quiet 'HEAD^{commit}' 2> /dev/null) || head=none
    printf 'head\t%s\n' "$head"
}

# Each path with tracked or untracked before it; a path Git had to quote holds a character no line can carry.
list_entries() {
    if is_repository; then
        { git_plainly ls-files --cached | sort -u | sed 's/^/tracked	/'
          git_plainly ls-files --others --exclude-standard | sed 's/^/untracked	/'; } | leave_out_private
    else
        find . \( -type f -o -type l \) | sed 's|^\./||' | sort | sed 's/^/untracked	/' | leave_out_private
    fi
}

leave_out_private() {
    local state path
    while IFS='	' read -r state path; do
        case "/$path/" in
            /.journal/* | */.git/*) continue ;;
        esac
        printf '%s\t%s\n' "$state" "$path"
    done | leave_out_program_files
}

# Leaves out each path whose file name is one of PRIVATE_FILES, in any folder.
leave_out_program_files() {
    local names
    names=$(printf '%s\n' "${PRIVATE_FILES:-}" | grep -v '^$' | sed 's#[]\\/.*^$|+?(){}[]#\\&#g' | paste -sd '|' -)
    if [ -z "$names" ]; then
        cat
        return
    fi
    grep -vE "(	|/)($names)\$" || :
}

print_files() {
    local state path
    while IFS='	' read -r state path; do
        case "$path" in
            \"*) printf 'unsupported\t%s\n' "$path" ;;
            *) print_file "$state" "$path" ;;
        esac
    done
}

# A tracked file deleted from the folder is left out: it is a deletion.
print_file() {
    if [ -L "$2" ]; then
        print_link "$1" "$2"
    elif [ -f "$2" ]; then
        print_regular "$1" "$2"
    elif [ -e "$2" ]; then
        printf 'unsupported\t%s\n' "$2"
    fi
}

# Anything but a file, a link or a folder, such as a pipe, which Git does not list and a transfer cannot carry.
print_unsupported() {
    find . -path ./.git -prune -o -path ./.journal -prune -o \( ! -type f ! -type l ! -type d \) -print |
        sed 's|^\./||' | sort | sed 's/^/unsupported	/'
}

print_link() {
    local target blob
    target=$(readlink "$2")
    blob=$(printf '%s' "$target" | git_plainly hash-object --stdin)
    printf 'file\t%s\t120000\t%s\t%s\t%s\n' "$1" "$blob" "${#target}" "$2"
}

print_regular() {
    local mode=100644 blob bytes
    [ -x "$2" ] && mode=100755
    blob=$(git_plainly hash-object -- "$2")
    bytes=$(wc -c < "$2" | tr -d ' ')
    printf 'file\t%s\t%s\t%s\t%s\t%s\n' "$1" "$mode" "$blob" "$bytes" "$2"
}

print_base() {
    [ -n "$1" ] || return 0
    if ! git_plainly cat-file -e "$1^{commit}" 2> /dev/null; then
        printf 'base-missing\t%s\n' "$1"
        return 0
    fi
    git_plainly ls-tree -r --full-tree "$1" | sed -n 's/^\([^ ]*\) blob \([^	]*\)	/base	\1	\2	/p'
}

main "$@"
