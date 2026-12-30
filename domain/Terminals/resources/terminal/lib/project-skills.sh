# Gives a chat's private home the project's own skills, so the driver sees them and nothing of the user's home.

# Links every skill of the project's own skill folder into the chat's. A later folder wins over an earlier one. One that is
# linked already is left as it is, one the project no longer has goes, and a folder of that name stays.
#   link_project_skills <skill folder of the project> <skill folder of the chat>
link_project_skills() {
    local source=$1 target=$2 skill link
    [ -d "$source" ] || return 0
    mkdir -p "$target" || return 1
    for link in "$target"/*; do
        [ ! -L "$link" ] || [ -e "$link" ] || rm -f -- "$link" || return 1
    done
    for skill in "$source"/*; do
        [ -e "$skill" ] || continue
        link=$target/${skill##*/}
        [ ! "$link" -ef "$skill" ] || continue
        [ ! -d "$link" ] || [ -L "$link" ] || continue
        rm -f -- "$link" && ln -s "$skill" "$link" || return 1
    done
}
