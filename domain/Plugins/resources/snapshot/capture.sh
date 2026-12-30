#!/bin/sh
# Copies the files a check may read from the checkout FOLDER into the new folder TARGET, within PRIVATE_FILES, MAX_FILE_BYTES
# and MAX_TOTAL_BYTES, and prints each change, file and file left out, then the result. With REACH=changes the changes count
# from where the branch left MAIN_BRANCH, or on it from SINCE. A file that changes meanwhile empties the copy. With
# SAYS_SHARE=yes it prints on output 3 which part of the work is done, such as 40%.
set -eu

NEWLINE='
'

CONFIG_BYTES_MOST=65536

# The times the work goes over all files: to look at each, to copy, to hash the copy, to compare it, and to send it.
ROUNDS=5

main() {
    local folder=${FOLDER:?} target=${TARGET:?} before after
    [ "${SAYS_SHARE:-}" = yes ] || exec 3> /dev/null
    mkdir -p "$target"
    cd "$folder"
    if ! git_plainly rev-parse --git-dir > /dev/null 2>&1; then
        printf 'result\tunsupported-source\n'
        return 0
    fi
    WORK=$(mktemp -d "${TMPDIR:-/tmp}/listed.XXXXXX")
    trap 'rm -rf -- "$WORK"' EXIT
    if [ -n "${AGAINST:-}" ] && ! git_plainly cat-file -e "$AGAINST^{commit}" 2> /dev/null; then
        printf 'result\tunknown-base\n'
        return 0
    fi
    before=$(state_of_checkout)
    printf 'head\t%s\n' "$(head_of_checkout)"
    printf 'reach\t%s\n' "${REACH:-project}"
    if [ "${REACH:-project}" = changes ]; then
        BASE=$(base_of_changes)
        list_changes | leave_out_private_changes
        print_changed_lines
    fi
    print_config
    if [ -n "${AGAINST:-}" ]; then
        print_removed
    elif [ "${REACH:-project}" = project ]; then
        print_dirty
    fi
    copy_allowed "$target"
    [ -z "${SETTINGS_FILE:-}" ] || [ -n "${AGAINST:-}" ] || copy_config "$target/$SETTINGS_FILE"
    after=$(state_of_checkout)
    if [ "$before" != "$after" ] || ! is_copy_current; then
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

# The commit the changes count from: where the branch left the main branch, or on the main branch itself the commit of the
# last check of the whole project. HEAD when neither is known, so only what is not committed counts.
base_of_changes() {
    local head main base
    head=$(head_of_checkout)
    if main=$(main_branch) && base=$(git_plainly merge-base HEAD "$main" 2> /dev/null) && [ "$base" != "$head" ]; then
        printf '%s' "$base"
    elif [ -n "${SINCE:-}" ] && git_plainly merge-base --is-ancestor "$SINCE" HEAD 2> /dev/null; then
        printf '%s' "$SINCE"
    else
        printf '%s' "$head"
    fi
}

# The main branch as the remote has it, or else as it stands here; the branch of the project goes before what Git says.
main_branch() {
    local name branch
    for name in "${MAIN_BRANCH:-}" "$(git_plainly symbolic-ref --quiet --short refs/remotes/origin/HEAD)" main master; do
        [ -n "$name" ] || continue
        name=${name#origin/}
        for branch in "refs/remotes/origin/$name" "refs/heads/$name"; do
            ! git_plainly rev-parse --verify --quiet "$branch^{commit}" > /dev/null || { printf '%s' "$branch"; return 0; }
        done
    done
    return 1
}

# Each path that differs from the base, after its two letters of git status.
list_changes() {
    if [ "$BASE" = "$(head_of_checkout)" ]; then
        git_plainly status --porcelain=v1 --untracked-files=all | sed 's/^\(..\) /change	\1	/'
        return 0
    fi
    git_plainly diff --name-status --no-renames --no-ext-diff --no-textconv "$BASE" | sed 's/^\(.\)	/change	\1 	/'
    git_plainly ls-files --others --exclude-standard | sed 's/^/change	??	/'
}

# HEAD, the staged entries and the changed paths together: any change between two readings shows in it.
state_of_checkout() {
    head_of_checkout
    git_plainly ls-files --stage
    git_plainly status --porcelain=v1 --untracked-files=all
}

# The sha256 and the path of each path read, many files at a time.
hash_paths() {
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

# The first and last line of each part of a file that differs from the base, as it stands in the folder now; a part that was
# only taken away names the line before it. Programs the repository names for a diff are never run.
print_changed_lines() {
    local path
    [ "$(head_of_checkout)" != none ] || return 0
    git_plainly diff --name-only --no-ext-diff --no-textconv --diff-filter=d "$BASE" | while IFS= read -r path; do
        is_private "$path" || print_lines "$path"
    done
}

# The project's own settings for the checker, which SETTINGS_FILE names. Git ignores the file in most projects, and a
# worktree has none, so it uses the one of the folder its repository stands in, which only this function enters.
print_config() (
    local name=${SETTINGS_FILE:-} common
    [ -n "$name" ] && ! is_private "$name" || return 0
    if [ ! -f "$name" ]; then
        common=$(git_plainly rev-parse --path-format=absolute --git-common-dir 2> /dev/null) || return 0
        cd "${common%/.git}" 2> /dev/null || return 0
    fi
    print_packed_config "$name"
)

# Puts those settings in the copy too, at their own path, when Git ignores them and so they are not among its files, and
# prints the file like the others: the copy holds nothing its report does not name.
copy_config() {
    local packed
    [ ! -e "$1" ] || return 0
    packed=$(print_config)
    [ -n "$packed" ] || return 0
    mkdir -p "${1%/*}"
    printf '%s' "${packed#*	}" | base64 -d > "$1"
    printf 'file\t%s\t%s\t%s\n' "$(printf '%s\n' "$1" | hash_paths | cut -c 1-64)" "$(wc -c < "$1" | tr -d ' ')" "$SETTINGS_FILE"
}

# The file packed on one line; nothing for one that is missing, too large or lies behind a link.
print_packed_config() {
    [ -f "$1" ] && ! is_linked "$1" && [ "$(wc -c < "$1")" -le "$CONFIG_BYTES_MOST" ] || return 0
    printf 'config\t%s\n' "$(base64 < "$1" | tr -d '\n')"
}

print_lines() {
    local first count
    git_plainly --literal-pathspecs diff -U0 --no-color --no-ext-diff --no-textconv "$BASE" -- "$1" \
        | sed -n 's/^@@ -[0-9,]* +\([0-9,]*\) @@.*/\1/p' \
        | while IFS=, read -r first count; do
            count=${count:-1}
            [ "$count" -gt 0 ] || count=1
            [ "$first" -gt 0 ] || first=1
            printf 'lines\t%s\t%s\t%s\n' "$first" "$((first + count - 1))" "$1"
        done
}

# Every tracked and untracked path, or with AGAINST only those that differ from that commit and those of DIRTY.
list_paths() {
    if [ -n "${AGAINST:-}" ]; then
        differing_paths
        return 0
    fi
    { git_plainly ls-files --cached; git_plainly ls-files --others --exclude-standard; } | sort -u
}

differing_paths() {
    {
        git_plainly diff --name-only --no-renames --no-ext-diff --no-textconv "$AGAINST"
        git_plainly ls-files --others --exclude-standard
        printf '%s\n' "${DIRTY:-}"
    } | sed '/^$/d' | sort -u
}

# The paths that differ and are gone from the folder.
print_removed() {
    local path
    differing_paths | while IFS= read -r path; do
        [ -e "$path" ] || [ -L "$path" ] || is_private "$path" || printf 'removed\t%s\n' "$path"
    done
}

# The paths that are not committed, which a later comparison with this commit would not name once they are undone.
print_dirty() {
    local path
    git_plainly status --porcelain=v1 --no-renames --untracked-files=all | sed 's/^...//' | while IFS= read -r path; do
        is_private "$path" || printf 'dirty\t%s\n' "$path"
    done
}

# Copies each tracked or untracked file present in the folder, within the limits, and prints what it did. Each step takes
# all files together, as a program started for each one takes minutes in a large project.
copy_allowed() {
    list_paths > "$WORK/listed"
    TOTAL=$(wc -l < "$WORK/listed")
    print_readable < "$WORK/listed" > "$WORK/readable"
    grep '^denied' "$WORK/readable" || :
    sed -n 's/^read	//p' "$WORK/readable" | measure_paths | leave_out_large > "$WORK/sized"
    grep '^denied' "$WORK/sized" || :
    sed -n 's/^copy	[0-9]*	//p' "$WORK/sized" > "$WORK/paths"
    [ -s "$WORK/paths" ] || return 0
    TOTAL=$(wc -l < "$WORK/paths")
    COPYFILE_DISABLE=1 tar -cf "$WORK/copy.tar" -T "$WORK/paths"
    keep_counted 1 "$WORK/unpacked" tar -xpvf "$WORK/copy.tar" -C "$1"
    rm -f "$WORK/copy.tar"
    (cd "$1" && keep_counted 2 "$WORK/hashes" hash_paths < "$WORK/paths")
    print_copied
}

# Each path as "read", or as "denied" for a private one; a link, what lies behind one and a file that is gone say nothing.
# A name with a backslash is left out too, as tar and shasum write it in a way of their own.
print_readable() {
    local path count=0
    while IFS= read -r path; do
        count=$((count + 1))
        say_share 0 "$count"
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
measure_paths() {
    tr '\n' '\0' | xargs -0 wc -c 2> /dev/null | sed -n 's|^ *\([0-9][0-9]*\) \./|\1	./|p'
}

leave_out_large() {
    local size path total=0
    while IFS='	' read -r size path; do
        if [ "$size" -gt "${MAX_FILE_BYTES:-1048576}" ]; then
            printf 'denied\ttoo-large\t%s\n' "${path#./}"
            continue
        fi
        total=$((total + size))
        if [ "$total" -gt "${MAX_TOTAL_BYTES:-52428800}" ]; then
            printf 'denied\tover-total\t%s\n' "${path#./}"
            continue
        fi
        printf 'copy\t%s\t%s\n' "$size" "$path"
    done
}

# One line for each copied file: its sha256, its size and its path. Both lists hold the files in the same order.
print_copied() {
    sed -n 's/^copy	//p' "$WORK/sized" | paste "$WORK/hashes" - \
        | sed 's|^\([0-9a-f]\{64\}\)  [^	]*	\([0-9]*\)	\./|file	\1	\2	|'
}

# Whether every copied file still has, in the folder, the bytes its copy has.
is_copy_current() {
    [ -s "$WORK/paths" ] || return 0
    keep_counted 3 "$WORK/compared" hash_paths < "$WORK/paths" && cmp -s "$WORK/compared" "$WORK/hashes"
}

# Runs a command that prints a line for each file, keeps what it prints in a file and says how far it is; it fails when the
# command does:
#   keep_counted <rounds before it> <file> <command> <arguments>
keep_counted() {
    local round=$1 kept=$2
    shift 2
    rm -f "$WORK/failed"
    { "$@" 2>&1 || : > "$WORK/failed"; } | tee "$kept" | follow_round "$round"
    [ ! -e "$WORK/failed" ]
}

follow_round() {
    local line count=0
    while IFS= read -r line; do
        count=$((count + 1))
        say_share "$1" "$count"
    done
}

# Prints which part of all rounds is done, each time it is a percent more: say_share <rounds before this one> <files of this one>
say_share() {
    local share=$(((100 * $1 + 100 * $2 / TOTAL) / ROUNDS))
    [ "$share" -gt "${SHARE:-0}" ] || return 0
    SHARE=$share
    printf '%s%%\n' "$share" >&3
}

main "$@"
