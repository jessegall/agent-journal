# Looks at the copies of projects the journal made for subagents on this machine, for the check of every minute in
# end-commands.sh. It sends what a copy holds that is in no other place, and removes one once the journal says so. It uses
# copy-state.sh and COPIES of sweep-containers.sh.

# The folder with the loose files of the copies that were removed.
CHANGES_FOLDER="${HOME:-}/.local/share/journal/kept-changes"
# The most files and commits that are sent of one copy by their names.
NAME_LIMIT=20

# Removes the copies the journal is done with and looks at those it asks about. One the journal does not know is left
# alone.
#   sweep_copies <origin>
sweep_copies() {
    local reply branch branches removal
    remove_empty_folders
    branches=",$(print_copy_branches)"
    [ "$branches" = , ] || {
        reply=$(request_journal "$1" "copies=${branches#,}")
        printf '%s' "$reply" | jq -c '.copyRemovals // [] | .[]' 2> /dev/null | while IFS= read -r removal; do
            branch=$(printf '%s' "$removal" | jq -r .branch)
            is_named_copy "$branches" "$branch" && remove_copies_on "$1" "$branch" "$removal"
        done
        for branch in $(print_answer copiesToRead "$reply"); do
            is_named_copy "$branches" "$branch" && send_copies_on "$1" "$branch"
        done
    }
    remove_old_changes "$CHANGES_FOLDER"
}

# Removes the folders that hold no copy, as after one that could not be made; the journal would take them for a copy. One
# that was made a moment ago is left out, as its copy may just be coming.
remove_empty_folders() {
    local folder
    for folder in "$COPIES"/journal-*/; do
        [ -n "$(find "${folder%/}" -prune -mmin +10 2> /dev/null)" ] || continue
        # It removes no folder that holds anything.
        rmdir "$folder" 2> /dev/null
    done
}

# The branches of the copies on this machine, with a comma between them.
print_copy_branches() {
    local folder branches=''
    for folder in "$COPIES"/journal-*/; do
        [ -d "$folder" ] || break
        folder=${folder%/}
        branches="$branches,journal/${folder##*/journal-}"
    done
    printf '%s' "${branches#,}"
}

# Whether the journal was asked about the copy on the branch: is_named_copy <branches> <branch>
is_named_copy() {
    case "$1," in *",$2,"*) return 0 ;; *) return 1 ;; esac
}

# The folders of the copy on the branch, one for each project: print_copies_on <branch>
print_copies_on() {
    local copy
    for copy in "$COPIES/journal-${1#journal/}"/*/; do
        [ -e "$copy/.git" ] && printf '%s\n' "${copy%/}"
    done
}

# send_copies_on <origin> <branch>
send_copies_on() {
    local copy
    print_copies_on "$2" | while IFS= read -r copy; do
        read_copy "$copy" "$2" && send_copy "$1" "$2" "bytes=$(print_known_copy_size "$copy")"
    done
}

# Sends what read_copy found: send_copy <origin> <branch> [<one more field>]
send_copy() {
    local origin=$1 branch=$2 name
    set -- ${3:+--data "$3"} --data "copy=$branch" --data "head=$COPY_HEAD" \
        --data "fileCount=$(count_lines "$COPY_FILES")" --data "commitCount=$(count_lines "$COPY_COMMITS")"
    while IFS= read -r name; do
        [ -z "$name" ] || set -- "$@" --data-urlencode "files[]=$name"
    done << NAMES
$(printf '%s\n' "$COPY_FILES" | head -n "$NAME_LIMIT")
NAMES
    while IFS= read -r name; do
        [ -z "$name" ] || set -- "$@" --data-urlencode "commits[]=$name"
    done << NAMES
$(printf '%s\n' "$COPY_COMMITS" | head -n "$NAME_LIMIT")
NAMES
    send_signed "${JOURNAL_TOKEN:-}" --fail --max-time 20 --connect-timeout 5 "$@" \
        "$origin/hooks/journal/terminal-commands" > /dev/null 2>&1
}

count_lines() {
    if [ -n "$1" ]; then
        printf '%s\n' "$1" | wc -l | tr -d ' '
    else
        printf '0'
    fi
}

# remove_copies_on <origin> <branch> <removal of the journal>
remove_copies_on() {
    local copy
    print_copies_on "$2" | while IFS= read -r copy; do
        remove_copy "$1" "$copy" "$2" "$3"
    done
}

# Removes the copy with its branch, when it still stands as the journal read it or when a user had it removed however it
# stands. One with anything new stays, and the journal gets what it holds now.
#   remove_copy <origin> <copy> <branch> <removal of the journal>
remove_copy() {
    local root changes
    read_copy "$2" "$3" && root=$(print_project_of "$2") || return 0
    if ! is_copy_removable "$4"; then
        send_copy "$1" "$3" kept=1
        return 0
    fi
    changes=$(keep_changes "$2" "$3" "$CHANGES_FOLDER") || return 0
    git -C "$root" worktree remove --force "$2" 2> /dev/null || return 0
    git -C "$root" branch -D "$3" > /dev/null 2>&1
    rmdir "$(dirname "$2")" 2> /dev/null
    send_signed "${JOURNAL_TOKEN:-}" --fail --max-time 20 --connect-timeout 5 --data "removedCopy=$3" \
        --data-urlencode "changes=$changes" "$1/hooks/journal/terminal-commands" > /dev/null 2>&1
}

# Whether what read_copy found may be lost: is_copy_removable <removal of the journal>
is_copy_removable() {
    printf '%s' "$1" | jq -e --arg head "$COPY_HEAD" --arg files "$COPY_FILES" --arg commits "$COPY_COMMITS" \
        '.isForced or (.head == $head and $commits == "" and (($files | split("\n")) - .files - [""]) == [])' \
        > /dev/null 2>&1
}
