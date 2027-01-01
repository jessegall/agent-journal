# Fills a new worktree from a clean copy of its commit, where the disk lets two files share their blocks: agents that
# start on one commit then write its files once. Each worktree stays whole by itself and no agent sees the clean copies,
# which stand in CLEAN, so those may go at any moment. Sourced by prepare.sh.

# How many clean copies of a project stay: those used last.
CLEAN_COPIES_KEPT=3

# Puts the files of BASE in SOURCE and its index in the entry of the worktree. The index comes last, so a worktree that
# has one has all its files. One that broke off halfway has a mark in its entry and is filled again; any other that
# holds files is left alone, as an agent may have worked there:  fill_worktree <entry>
fill_worktree() {
    local mark=$1/journal-filling
    if [ ! -f "$1/index" ] && { [ -f "$mark" ] || [ "$(ls -A "$SOURCE")" = .git ]; }; then
        : > "$mark"
        write_worktree_files "$1" "${CLEAN:+$CLEAN/$BASE}" || return 1
    fi
    rm -f "$mark"
}

write_worktree_files() {
    [ -z "$2" ] || ! take_clean_copy "$2" "$1" || return 0
    git -C "$SOURCE" reset --quiet --hard --no-recurse-submodules || return 1
    [ -z "$2" ] || keep_clean_copy "$2" "$1"
}

take_clean_copy() {
    [ -f "$1/index" ] && cp -a --reflink=always "$1/files/." "$SOURCE" 2> /dev/null &&
        cp "$1/index" "$2/index.new" && mv "$2/index.new" "$2/index" || return 1
    touch "$1"
}

# Keeps the files as they are now for the next agents. The first agent on a commit only leaves a folder, as most commits
# get no other; the second one makes the copy. One that broke off has no index, so nobody takes it.
keep_clean_copy() {
    write_clean_copy "$1" "$2"
    remove_old_clean_copies
}

write_clean_copy() {
    ! mkdir "$1" 2> /dev/null || return 0
    can_share_blocks "$1" && mkdir "$1/files" 2> /dev/null || return 0
    cp -a --reflink=always "$SOURCE/." "$1/files" 2> /dev/null && rm "$1/files/.git" &&
        cp "$2/index" "$1/index.new" && mv "$1/index.new" "$1/index" || return 0
}

# Whether the clean copy and the worktree lie on one disk that can: can_share_blocks <clean copy>
can_share_blocks() {
    local result=0
    cp --reflink=always "$SOURCE/.git" "$1/try" 2> /dev/null || result=1
    rm -f "$1/try"
    return "$result"
}

# Keeps the clean copies used last, and any used in the last ten minutes, as an agent may be cloning it. A folder
# without files, as a first agent leaves, goes after a day.
remove_old_clean_copies() {
    local folder count=0
    # The names are commits, so none holds a space or a line break.
    ls -td -- "$CLEAN"/*/ 2> /dev/null | while IFS= read -r folder; do
        if [ -f "${folder}index" ]; then
            count=$((count + 1))
            [ "$count" -gt "$CLEAN_COPIES_KEPT" ] && [ -n "$(find "$folder" -prune -mmin +10)" ] || continue
        else
            [ -n "$(find "$folder" -prune -mtime +0)" ] || continue
        fi
        rm -rf -- "$folder"
    done
}
