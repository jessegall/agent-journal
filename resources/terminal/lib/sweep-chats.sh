# Removes the folders of chats that are done, for the check in end-commands.sh: those of child agents that were cleaned up
# and of chats that were deleted, the sign-ins a run left, and the copies users started a chat in. It uses copy-state.sh,
# sweep-copies.sh, sweep-temporary.sh and left-ends.sh.

# The minutes a copy a user started a chat in stands without a change before it goes.
QUIET_COPY_MINUTES=1440
# The most folders of chats one look removes, as each can hold many files.
CHATS_LIMIT=20
# The most copies users started a chat in that one look reads, as each read goes over every file.
DATED_READS_LIMIT=5
# The minutes a copy that was read and kept is left alone while git shows no change, and one git could not remove or read.
KEPT_MINUTES=10080
FAILED_MINUTES=1440

#   sweep_chats <folder of the chats> <origin>
sweep_chats() {
    local names done_names folder count=0
    names=$(print_chat_names "$1")
    [ -n "$names" ] || return 0
    done_names=$(print_answer doneChats "$(request_journal "$2" "chats=$names&copies=$(print_copy_branches)")")
    [ -n "$done_names" ] && read_sweep_processes || return 0
    list_done_chats "$1" "$names" "$done_names" | while IFS= read -r folder; do
        ! remove_chat "$folder" "$2" || count=$((count + 1))
        [ "$count" -lt "$CHATS_LIMIT" ] || break
    done
    remove_unused_session_folders "$1"
}

# Removes the folders kept for sessions that no folder of a chat names any more. They are listed before the names are
# read, as a run that starts writes the name before it makes the folder: remove_unused_session_folders <folder of the chats>
remove_unused_session_folders() {
    local chats=$1 file place folder named=' '
    set -- "${chats%/*}"/session-folders/*/
    for file in "$chats"/*/session-folder; do
        [ ! -f "$file" ] || ! read -r place < "$file" || named="$named$place "
    done
    for folder in "$@"; do
        folder=${folder%/}
        [ -d "$folder" ] && [ ! -L "$folder" ] || continue
        case $named in *" ${folder##*/} "*) ;; *) rm -rf -- "$folder" ;; esac
    done
}

# The names of the folders of chats, with a comma between them.
print_chat_names() {
    local folder name names=''
    for folder in "$1"/*/; do
        folder=${folder%/}
        name=${folder##*/}
        case "$name" in '' | *[!0-9A-Za-z]*) continue ;; esac
        [ "${#name}" -eq 26 ] && names="$names,$name"
    done
    printf '%s' "${names#,}"
}

# The folders that go: those the journal is done with, without any it was not asked about. One something still runs in
# stays until a later look, as does a link: list_done_chats <folder of the chats> <names it was asked about> <names it gave>
list_done_chats() {
    local name
    for name in $3; do
        case ",$2," in *",$name,"*) ;; *) continue ;; esac
        [ -d "$1/$name" ] && [ ! -L "$1/$name" ] || continue
        is_chat_running "$PROCESSES" "$1/$name" || printf '%s\n' "$1/$name"
    done
}

# Removes the folder, with the temporary one, once the journal has the end and the output of every process of the chat
# and a sign-in in it is safe; it fails for one that stays: remove_chat <chat folder> <origin>
remove_chat() {
    local file
    report_left_ends "$2" "$1"
    for file in "$1"/processes/*.log.exit; do
        [ ! -f "$file" ] || return 1
    done
    release_sign_ins "$1" || return 1
    remove_temporary_folder "$1"
    rm -rf -- "$1"
}

# Takes the sign-ins out of the folders of chats whose run broke off, as after a crash, or that an older client left.
#   release_left_sign_ins <folder of the chats>
release_left_sign_ins() {
    local chats='' script folder
    # Each driver goes through all of them at once, as there can be hundreds of folders.
    for script in "$JOURNAL_BUNDLE"/lib/sign-ins/*.sh; do
        [ -f "$script" ] || continue
        [ -n "$chats" ] || chats=$(list_old_chats "$1")
        [ -n "$chats" ] || return 0
        (
            . "$script"
            printf '%s\n' "$chats" | list_left_sign_ins | while IFS= read -r folder; do
                release_sign_in "$folder"
            done
        )
    done
}

# Chats old enough that their runner had time to start.
list_old_chats() {
    find "$1" -mindepth 1 -maxdepth 1 -type d ! -name '.*' -mmin +10 2> /dev/null
}

# Of the folders on standard input, those that hold a sign-in and no longer have a runner.
list_left_sign_ins() {
    local folder
    while IFS= read -r folder; do
        [ -n "$folder" ] && has_sign_in "$folder" || continue
        read_sweep_processes && ! is_chat_running "$PROCESSES" "$folder" && printf '%s\n' "$folder"
    done
}

# Has each driver take its sign-in out of the folder; fails when one stays, as only that folder has it.
release_sign_ins() {
    local script left=0
    for script in "$JOURNAL_BUNDLE"/lib/sign-ins/*.sh; do
        [ ! -f "$script" ] || ( . "$script" && { ! has_sign_in "$1" || release_sign_in "$1"; } ) || left=1
    done
    return "$left"
}

# Removes unused copies that users started a chat in and reports the removals to the Journal. One that was read and kept
# is not read again until git shows a change, and one look reads only a few.
#   sweep_dated_copies <folder of the chats> <origin>
sweep_dated_copies() {
    local root folder head copy tab reads=0
    tab=$(printf '\t')
    list_quiet_copies "$1" | while IFS=$tab read -r root folder head copy; do
        ! is_kept_still "$root" "$folder" "$head" || continue
        [ "$reads" -lt "$DATED_READS_LIMIT" ] || break
        reads=$((reads + 1))
        read_copy "$copy" '' || { note_kept "$root" "$copy" failed; continue; }
        [ -z "$COPY_FILES$COPY_COMMITS" ] || { note_kept "$root" "$copy" "$COPY_HEAD"; continue; }
        # Without force, so git looks once more itself.
        git -C "$root" worktree remove "$copy" 2> /dev/null || { note_kept "$root" "$copy" failed; continue; }
        rmdir "${copy%/*}" 2> /dev/null
        request_journal "$2" "removedFolder=${copy#"$COPIES"/}" > /dev/null
    done
}

# The copies users started a chat in that no chat runs in and that did not change for a day, each as its project folder,
# git's own folder, its commit and itself with a tab between them: list_quiet_copies <folder of the chats>
list_quiet_copies() {
    local chats copy root digits='[0-9][0-9][0-9][0-9][0-9][0-9]'
    chats=$(cd "$1" && pwd -P) || return 0
    # The pattern is left open for the shell to fill in.
    # shellcheck disable=SC2231
    for copy in "$COPIES"/[0-9][0-9]$digits-$digits/*/; do
        copy=${copy%/}
        [ -e "$copy/.git" ] && root=$(print_project_of "$copy") || continue
        # Those of another project are for the terminals of that project.
        case "$chats" in "$root"/*) ;; *) continue ;; esac
        ! is_copy_used "$root" "$copy" && read_dated_git "$copy" && is_copy_quiet "$DATED_GIT" || continue
        printf '%s\t%s\t%s\t%s\n' "$root" "$DATED_GIT" "$DATED_HEAD" "$copy"
    done
}

# Those of them in which git finds all they hold in another place, for the preview of the round, which changes nothing:
# list_left_copies <folder of the chats>
list_left_copies() {
    local root folder head copy tab
    tab=$(printf '\t')
    list_quiet_copies "$1" | while IFS=$tab read -r root folder head copy; do
        read_copy "$copy" '' && [ -z "$COPY_FILES$COPY_COMMITS" ] && printf '%s\n' "$copy"
    done
}

# Reads git's own folder of the copy into DATED_GIT and the commit it stands on into DATED_HEAD: read_dated_git <copy>
read_dated_git() {
    local answer newline='
'
    answer=$(run_git_in "$1" rev-parse --absolute-git-dir HEAD)
    DATED_GIT=${answer%%"$newline"*}
    DATED_HEAD=${answer#*"$newline"}
    [ -d "$DATED_GIT" ]
}

# Keeps in git's own folder of the copy that it stays, with what has to change before it is read again: the commit it
# stands on, and the branches of the project when only commits hold it: note_kept <project folder> <copy> <head or failed>
note_kept() {
    local refs=files
    [ "$3" = failed ] || [ -n "$COPY_FILES" ] || refs=$(print_refs "$1")
    read_dated_git "$2" && printf '%s\n%s\n' "$3" "$refs" > "$DATED_GIT/journal-kept"
}

# Whether the copy was read and stays, and git shows no change since: is_kept_still <project folder> <git folder> <head>
is_kept_still() {
    local note="$2/journal-kept" head='' refs=''
    [ -f "$note" ] || return 1
    { read -r head; read -r refs; } < "$note"
    if [ "$head" = failed ]; then
        [ -n "$(find "$note" -prune -mmin "-$FAILED_MINUTES" 2> /dev/null)" ]
        return
    fi
    [ "$head" = "$3" ] && [ -n "$(find "$note" -prune -mmin "-$KEPT_MINUTES" 2> /dev/null)" ] &&
        [ -z "$(find "$2/index" -prune -newer "$note" 2> /dev/null)" ] || return 1
    [ "$refs" = files ] || [ "$refs" = "$(print_refs "$1")" ]
}

# A short sum of where every branch of the project stands: print_refs <project folder>
print_refs() {
    run_git_in "$1" for-each-ref --format='%(objectname)' refs/heads refs/remotes | cksum
}

# Whether a chat of any journal runs in the copy: is_copy_used <project folder> <copy>
is_copy_used() {
    local running pid
    for running in "$1"/.journal/*/chats/*/running.json; do
        [ -f "$running" ] || continue
        pid=$(HOME=/dev/null jq -r --arg copy "$2" 'select(.folder == $copy) | .pid' "$running" 2> /dev/null)
        [ -z "$pid" ] || ! kill -0 "$pid" 2> /dev/null || return 0
    done
    return 1
}

# Whether git changed nothing in the copy for a while: is_copy_quiet <git folder>
is_copy_quiet() {
    [ -n "$(find "$1/index" -prune -mmin "+$QUIET_COPY_MINUTES" 2> /dev/null)" ]
}
