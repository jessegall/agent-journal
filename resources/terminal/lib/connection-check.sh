# Keeps a folder's journal connection out of Git and finds logins that earlier chats left inside the project.

# A connection file Git keeps would share the folder's key with everyone who has the repository.
refuse_shared_connection() {
    local shared
    shared=$(git_kept_files "$JOURNAL_SERVER_FOLDER") || return 0
    [ -n "$shared" ] || return 0
    printf 'journal: Git keeps the journal connection of this folder:\n%s\n' "$shared" >&2
    printf '%s\n' 'Take it out of Git with git rm -r --cached .journal, link the folder again, then run journal.' >&2
    exit 1
}

# Chats before this kept their logins in .journal/<server>/<chat>; they are named by path and removed when the owner says so.
offer_old_logins_removal() {
    local folders kept answer
    folders=$(old_chat_folders)
    kept=$(git_kept_files "$JOURNAL_PROJECT_ROOT/.journal") || kept=
    [ -n "$folders" ] || [ -n "$kept" ] || return 0
    printf '%s\n' 'journal: earlier chats left logins inside this project:' >&2
    printf '%s\n' "$folders" "$kept" | sed '/^$/d; s/^/  /' >&2
    [ -z "$kept" ] || printf '%s\n' 'Take those out of Git with git rm --cached, and sign in to the program again to replace the login.' >&2
    [ -n "$folders" ] || return 0
    ( : < /dev/tty ) 2> /dev/null || return 0
    printf '%s' 'Remove the folders of those chats now? [y/N] ' >&2
    IFS= read -r answer < /dev/tty || return 0
    case "$answer" in
        y|Y|yes) remove_old_chat_folders "$folders" ;;
    esac
}

# A chat folder of the earlier layout is a folder beside the connection files that holds a login.
old_chat_folders() {
    local folder
    for folder in "$JOURNAL_SERVER_FOLDER"/*; do
        [ -d "$folder" ] && [ ! -L "$folder" ] || continue
        [ "${folder##*/}" != bundles ] || continue
        if [ -e "$folder/.credentials.json" ] || [ -e "$folder/auth.json" ]; then
            printf '%s\n' "$folder"
        fi
    done
}

remove_old_chat_folders() {
    local folder
    printf '%s\n' "$1" | while IFS= read -r folder; do
        [ -n "$folder" ] && rm -rf -- "$folder"
    done
    printf '%s\n' 'journal: removed. Sign in to the program again to replace the login those folders held.' >&2
}

# Git's own answer decides first: outside a repository nothing is kept.
git_kept_files() {
    local files
    command -v git > /dev/null 2>&1 || return 1
    git -C "$JOURNAL_PROJECT_ROOT" rev-parse --is-inside-work-tree > /dev/null 2>&1 || return 1
    files=$(git -C "$JOURNAL_PROJECT_ROOT" ls-files --cached -- "$1") || return 1
    printf '%s\n' "$files" | sed '/^$/d'
}
