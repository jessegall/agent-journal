# Keeps a folder's journal connection out of Git and finds logins that earlier chats left inside the project.

# A connection file Git keeps would share the folder's key with everyone who has the repository.
refuse_shared_connection() {
    local shared
    shared=$(git_kept_files "$JOURNAL_SERVER_FOLDER") || return 0
    [ -n "$shared" ] || return 0
    text_of connection.in_git >&2
    printf '%s\n' "$shared" >&2
    text_of connection.out_of_git >&2
    exit 1
}

# Chats before this kept their logins in .journal/<server>/<chat>; they are named by path and removed when the owner says so.
offer_old_logins_removal() {
    local folders kept answer
    folders=$(old_chat_folders)
    kept=$(git_kept_files "$JOURNAL_PROJECT_ROOT/.journal") || kept=
    [ -n "$folders" ] || [ -n "$kept" ] || return 0
    text_of connection.old_logins >&2
    printf '%s\n' "$folders" "$kept" | sed '/^$/d; s/^/  /' >&2
    [ -z "$kept" ] || text_of connection.logins_out_of_git >&2
    [ -n "$folders" ] || return 0
    ( : < /dev/tty ) 2> /dev/null || return 0
    printf '%s ' "$(text_of connection.remove_question)" >&2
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
    text_of connection.removed >&2
}

# Git's own answer decides first: outside a repository nothing is kept.
git_kept_files() {
    local files
    command -v git > /dev/null 2>&1 || return 1
    git -C "$JOURNAL_PROJECT_ROOT" rev-parse --is-inside-work-tree > /dev/null 2>&1 || return 1
    files=$(git -C "$JOURNAL_PROJECT_ROOT" ls-files --cached -- "$1") || return 1
    printf '%s\n' "$files" | sed '/^$/d'
}
