# A chat loads its own profile skills and links the project's skills for its program.

write_chat_skills() (
    local target=$1 project=$2 reply=$3 paths file entry name
    umask 077
    mkdir -p "$target" || return 1
    paths=$(printf '%s' "$reply" | jq -er '
        .skills // {} | to_entries
        | if all(.[]; (.key | test("^[a-z0-9]+(-[a-z0-9]+)*/SKILL[.]md$")) and (.value | type == "string"))
          then map(.key) | join("\n") else error("invalid skill paths") end
    ') || return 1

    printf '%s\n' "$paths" | while IFS= read -r file; do
        [ -n "$file" ] || continue
        mkdir "$target/${file%/*}" || exit 1
        printf '%s' "$reply" | jq -jer --arg file "$file" '.skills[$file]' > "$target/$file" || exit 1
    done || return 1

    for entry in "$project"/*; do
        [ -d "$entry" ] && [ -f "$entry/SKILL.md" ] || continue
        name=${entry##*/}
        [ ! -e "$target/$name" ] && [ ! -L "$target/$name" ] || continue
        ln -s "$entry" "$target/$name" || return 1
    done
)
