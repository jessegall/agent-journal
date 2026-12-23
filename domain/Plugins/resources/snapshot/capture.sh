#!/bin/sh
# Copies the allowed files of the repository checkout at FOLDER into the new folder TARGET for a check, and prints one
# line each, fields split by tabs: its head, each changed path with its Git status, the first and last line of each part
# changed since HEAD, each file copied with its sha256 and size, each file left out and why, then the result. .git,
# .journal, links and what lies behind one, the names in PRIVATE_FILES and files over MAX_FILE_BYTES or past
# MAX_TOTAL_BYTES stay out. When HEAD, the index or a copied file changes during the copy, the copy is emptied and the
# result is changing; a folder that is no repository is refused.
set -eu

NEWLINE='
'

main() {
    local folder=${FOLDER:?} target=${TARGET:?} before after
    mkdir -p "$target"
    cd "$folder"
    if ! git_plainly rev-parse --git-dir > /dev/null 2>&1; then
        printf 'result\tunsupported-source\n'
        return 0
    fi
    WORK=$(mktemp -d "${TMPDIR:-/tmp}/listed.XXXXXX")
    trap 'rm -rf -- "$WORK"' EXIT
    before=$(state_of_checkout)
    printf 'head\t%s\n' "$(head_of_checkout)"
    git_plainly status --porcelain=v1 --untracked-files=all | sed 's/^\(..\) /change	\1	/' | leave_out_private_changes
    print_changed_lines
    copy_allowed "$target"
    after=$(state_of_checkout)
    if [ "$before" != "$after" ] || ! copies_still_match; then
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

# The sha256 and the path of each path read, many files at a time.
hashes_of() {
    if command -v sha256sum > /dev/null 2>&1; then
        tr '\n' '\0' | xargs -0 sha256sum --
    else
        tr '\n' '\0' | xargs -0 shasum -a 256 --
    fi
}

# Whether the path is one no check may read: Git's or the journal's own, or a private file name in any folder.
is_private() {
    local name
    case "/$1/" in
        /.git/* | */.git/* | /.journal/* | */.journal/*) return 0 ;;
    esac
    name=${1##*/}
    # Only words of the shell itself: a program started here would run once for each file.
    case "$NEWLINE${PRIVATE_FILES:-}$NEWLINE" in
        *"$NEWLINE$name$NEWLINE"*) return 0 ;;
    esac
    return 1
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

# Copies each tracked or untracked file present in the folder, within the limits, and prints what it did. Each step takes
# all files together, as a program started for each one takes minutes in a large project.
copy_allowed() {
    list_paths | print_readable > "$WORK/readable"
    grep '^denied' "$WORK/readable" || :
    sed -n 's/^read	//p' "$WORK/readable" | sizes_of | leave_out_large > "$WORK/sized"
    grep '^denied' "$WORK/sized" || :
    sed -n 's/^copy	[0-9]*	//p' "$WORK/sized" > "$WORK/paths"
    [ -s "$WORK/paths" ] || return 0
    COPYFILE_DISABLE=1 tar -cf "$WORK/copy.tar" -T "$WORK/paths"
    tar -xpf "$WORK/copy.tar" -C "$1"
    rm -f "$WORK/copy.tar"
    (cd "$1" && hashes_of < "$WORK/paths") > "$WORK/hashes"
    print_copied
}

# Each path as "read", or as "denied" for a private one; a link, what lies behind one and a file that is gone say nothing.
# A name with a backslash is left out too, as tar and shasum write it in a way of their own.
print_readable() {
    local path
    while IFS= read -r path; do
        if is_private "$path"; then
            printf 'denied\tprivate\t%s\n' "$path"
        elif [ -f "$path" ] && ! is_linked "$path"; then
            case $path in
                *\\*) printf 'denied\tunreadable-name\t%s\n' "$path" ;;
                *) printf 'read\t./%s\n' "$path" ;;
            esac
        fi
    done
}

# The size and the path of each path read; the totals that wc adds have no ./ before them.
sizes_of() {
    tr '\n' '\0' | xargs -0 wc -c 2> /dev/null | sed -n 's|^ *\([0-9][0-9]*\) \./|\1	./|p'
}

leave_out_large() {
    awk -F '\t' -v limit="${MAX_FILE_BYTES:-1048576}" -v all="${MAX_TOTAL_BYTES:-52428800}" '{
        path = substr($0, length($1) + 2)
        name = substr(path, 3)
        if ($1 + 0 > limit + 0) { print "denied\ttoo-large\t" name; next }
        total += $1
        if (total > all + 0) { print "denied\tover-total\t" name; next }
        print "copy\t" $1 "\t" path
    }'
}

# One line for each copied file: its sha256, its size and its path.
print_copied() {
    awk -F '\t' '
        NR == FNR { size[substr($0, length($1) + length($2) + 3)] = $2; next }
        { path = substr($0, 67); print "file\t" substr($0, 1, 64) "\t" size[path] "\t" substr(path, 3) }
    ' "$WORK/sized" "$WORK/hashes"
}

# Whether every copied file still has, in the folder, the bytes its copy has.
copies_still_match() {
    [ -s "$WORK/paths" ] || return 0
    hashes_of < "$WORK/paths" 2> /dev/null | cmp -s - "$WORK/hashes"
}

main "$@"
