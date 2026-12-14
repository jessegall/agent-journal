# Links the user's own instructions, skills and commands into a chat's private home, so an empty home hides none of them.

# Links each named file or folder of the user's program home that exists.
link_personal_files() {
    local source=$1 target=$2 name
    shift 2
    for name do
        [ -e "$source/$name" ] || continue
        [ ! -e "$target/$name" ] && [ ! -L "$target/$name" ] || continue
        ln -s "$source/$name" "$target/$name" || return 1
    done
}

# Links each entry of the user's folder beside what the journal put in the target; a name the journal took stays its own.
link_personal_entries() {
    local source=$1 target=$2 entry name
    [ -d "$source" ] || return 0
    mkdir -p "$target" || return 1
    for entry in "$source"/*; do
        [ -e "$entry" ] || continue
        name=${entry##*/}
        [ ! -e "$target/$name" ] && [ ! -L "$target/$name" ] || continue
        ln -s "$entry" "$target/$name" || return 1
    done
}
