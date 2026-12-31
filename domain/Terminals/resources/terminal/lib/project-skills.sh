# Gives a chat's private home the project's own skills, so the driver sees them and nothing of the user's home.

# Links every skill of the project's own skill folder into the chat's. A later folder wins over an earlier one. One that is
# linked already is left as it is, one the project no longer has goes, and a folder of that name stays.
# With a third folder, a skill that lies outside it or holds a link is left out.
#   link_project_skills <skill folder of the project> <skill folder of the chat> [<folder the skills stay in>]
link_project_skills() {
    local source=$1 target=$2 within=${3:-} links='' skill link real
    [ -d "$source" ] || return 0
    if [ -n "$within" ]; then
        within=$(cd -P -- "$within" && pwd -P) || return 1
        links=$(find "$source"/*/ -type l 2> /dev/null) || :
    fi
    mkdir -p "$target" || return 1
    for link in "$target"/*; do
        [ ! -L "$link" ] || [ -e "$link" ] || rm -f -- "$link" || return 1
    done
    for skill in "$source"/*; do
        [ -e "$skill" ] || continue
        link=$target/${skill##*/}
        if [ -n "$within" ]; then
            real=$(cd -P -- "$skill" 2> /dev/null && pwd -P) || real=
            case "$links" in *"$skill/"*) real= ;; esac
            case "$real/" in
                "$within"/*) ;;
                *)
                    [ ! -L "$link" ] || rm -f -- "$link" || return 1
                    continue
                    ;;
            esac
        fi
        [ ! "$link" -ef "$skill" ] || continue
        [ ! -d "$link" ] || [ -L "$link" ] || continue
        rm -f -- "$link" && ln -s "$skill" "$link" || return 1
    done
}
