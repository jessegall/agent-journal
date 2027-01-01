# Keeps a folder's journal connection out of Git and finds logins that earlier chats left inside the project.

# A connection file Git keeps would share the folder's key with everyone who has the repository.
refuse_shared_connection() {
    local shared
    shared=$(git_kept_files "$JOURNAL_SERVER_FOLDER") || return 0
    [ -n "$shared" ] || return 0
    print_text connection.in_git >&2
    printf '%s\n' "$shared" >&2
    print_text connection.out_of_git >&2
    exit 1
}

# Chats before this kept their logins in .journal/<server>/<chat>; they are named by path and removed when the owner says so.
offer_leftover_logins_removal() {
    local folders kept
    folders=$(old_chat_folders)
    kept=$(git_kept_files "$JOURNAL_PROJECT_ROOT/.journal") || kept=
    [ -n "$folders" ] || [ -n "$kept" ] || return 0
    print_text connection.leftover_logins >&2
    printf '%s\n' "$folders" "$kept" | sed '/^$/d; s/^/  /' >&2
    [ -z "$kept" ] || print_text connection.logins_out_of_git >&2
    [ -n "$folders" ] || return 0
    ( : < /dev/tty ) 2> /dev/null || return 0
    confirm_leftover_logins_removal "$folders" || return 0
    remove_old_chat_folders "$folders"
}

# Shows the folders and asks whether to remove them; ends with 0 only when Remove is chosen.
confirm_leftover_logins_removal() {
    local values status=0
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    printf '%s\n' "$1" | HOME=/dev/null jq -R -s --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" \
        '{project: $project, folders: [split("\n")[] | select(. != "") | {folder: .}]}' > "$values" &&
        run_screen "$JOURNAL_BUNDLE/offline/leftover-logins.json" "$values" < /dev/tty 2> /dev/tty || status=1
    rm -f -- "$values"
    return "$status"
}

# A chat folder of the earlier layout is a folder beside the connection files that holds a login.
old_chat_folders() {
    local folder
    for folder in "$JOURNAL_SERVER_FOLDER"/*; do
        [ -d "$folder" ] && [ ! -L "$folder" ] || continue
        [ "${folder##*/}" != bundles ] || continue
        if has_login "$folder"; then
            printf '%s\n' "$folder"
        fi
    done
}

# Whether the folder holds the login file of any driver, as the bundle's list names them.
has_login() {
    local name
    while IFS= read -r name; do
        [ -n "$name" ] && [ -e "$1/$name" ] && return 0
    done < "$JOURNAL_BUNDLE/login-files"
    return 1
}

remove_old_chat_folders() {
    local folder
    printf '%s\n' "$1" | while IFS= read -r folder; do
        [ -n "$folder" ] && rm -rf -- "$folder"
    done
    print_text connection.removed >&2
}

# Git's own answer decides first: outside a repository nothing is kept.
git_kept_files() {
    local files
    command -v git > /dev/null 2>&1 || return 1
    git -C "$JOURNAL_PROJECT_ROOT" rev-parse --is-inside-work-tree > /dev/null 2>&1 || return 1
    files=$(git -C "$JOURNAL_PROJECT_ROOT" ls-files --cached -- "$1") || return 1
    printf '%s\n' "$files" | sed '/^$/d'
}
