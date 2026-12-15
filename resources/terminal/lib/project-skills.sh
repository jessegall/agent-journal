# Copies the project's own skills into a chat's private home, so the program sees them and nothing of the user's home.

# Copies every skill of the project's own skill folder into the chat's, which never writes into the project's folder.
copy_project_skills() {
    local source=$1 target=$2
    [ -d "$source" ] || return 0
    mkdir -p "$target" && cp -R "$source"/. "$target"/
}
