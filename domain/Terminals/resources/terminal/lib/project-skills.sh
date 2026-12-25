# Gives a chat's private home the project's own skills, so the driver sees them and nothing of the user's home.

# Links every skill of the project's own skill folder into the chat's. A later folder wins over an earlier one.
#   link_project_skills <skill folder of the project> <skill folder of the chat>
link_project_skills() {
    local source=$1 target=$2 skill
    [ -d "$source" ] || return 0
    mkdir -p "$target" || return 1
    for skill in "$source"/*; do
        [ -e "$skill" ] || continue
        rm -f -- "$target/${skill##*/}" && ln -s "$skill" "$target/${skill##*/}" || return 1
    done
}
