# The instruction files of the project the agent works in. Claude reads none of them itself here: it starts with only
# the settings of the chat folder, so that no setting, hook or server of the project loads.

# Writes the instruction files of the project, each under its name and with the files it imports filled in, to the file
# Claude reads as the instructions of its user, as do the subagents it starts itself; nothing for a project without any:
#   write_project_instructions <project root> <file>
write_project_instructions() {
    local root=$1 file=$2 name text
    rm -f -- "$file"

    for name in CLAUDE.md .claude/CLAUDE.md CLAUDE.local.md; do
        text=$(print_expanded "$root" "$name") || return 1
        [ -n "$text" ] || continue
        printf '%s\n\n%s\n\n' "$(print_text launcher.project_instructions file "$name")" "$text" >> "$file" || return 1
    done
}

# Writes the instructions to the folder of the chat's session, whose path stays while the session lives, and has the
# chat's CLAUDE.md import them from there. A changed text replaces the file in one move. Claude cannot import from a path
# with other signs than these, so such a chat gets the text itself: place_project_instructions <project root> <chat folder>
place_project_instructions() {
    local root=$1 config=$2 folder file
    folder=$(print_session_folder "$config") || return 1
    file=$folder/CLAUDE.md
    case $file in
        *[!A-Za-z0-9\ ._/+-]*)
            write_project_instructions "$root" "$config/CLAUDE.md"
            return
            ;;
    esac
    write_project_instructions "$root" "$file.$$" || { rm -f -- "$file.$$" && return 1; }
    if [ ! -f "$file.$$" ]; then
        rm -f -- "$file" "$config/CLAUDE.md"
        return
    fi
    mv -f -- "$file.$$" "$file" || return 1
    printf '@%s\n' "$file" | sed 's/ /\\ /g' > "$config/CLAUDE.md"
}

# Whether the chat's CLAUDE.md is there with the file it imports: has_project_instructions <chat folder>
has_project_instructions() {
    local first folder
    [ -f "$1/CLAUDE.md" ] && read -r first < "$1/CLAUDE.md" || return 1
    folder=$(print_session_folder "$1") || return 1
    case $first in @*) [ -f "$folder/CLAUDE.md" ] ;; esac
}

# Prints the file with each import outside code replaced by the text of its file, four files deep, as Claude does. One
# that is not there or leads out of the project becomes code, so Claude looks for none.
#   print_expanded <project root> <file>
print_expanded() (
    cd "$1" && root=$(pwd -P) || return 1
    file=$(find_inside "$root" "$2") || return 0
    print_filled "$root" "$file" 4 '|'
)

# Prints the file with its imports filled in, so many files deep; one that is being printed already is not filled in again.
#   print_filled <project root> <file> <depth> <files being printed, each between two bars>
print_filled() {
    local root=$1 file=$2 depth=$3 printing="$4$2|" piece import
    split_imports "$file" 2> /dev/null | while IFS= read -r piece; do
        case $piece in
            '') printf '\n' ;;
            ' '*) printf '%s' "${piece# }" ;;
            *)
                import=
                [ "$depth" -eq 0 ] || import=$(find_import "$root" "$file" "${piece#@}") || import=
                case $printing in *"|$import|"*) import= ;; esac
                if [ -n "$import" ]; then
                    print_filled "$root" "$import" "$((depth - 1))" "$printing"
                else
                    printf '`%s`' "$piece"
                fi
                ;;
        esac
    done
}

# Cuts a file in pieces, one a line: text after a space, an import as it stands, and an empty line where a line ends.
split_imports() {
    HOME=/dev/null jq -Rrs '
        def words: scan("[ \t]+|[^ \t]+") | if test("^@.") then . else " " + . end;
        def outside_code: split("`") | to_entries[] | . as $part
            | (if $part.key > 0 then " `" else empty end),
              ($part.value | if $part.key % 2 == 0 then words else " " + . end);

        foreach (rtrimstr("\n") | split("\n") | to_entries[]) as $line ({in_code: false};
            ($line.value | test("^[ \t]*```")) as $is_mark
            | {is_code: (.in_code or $is_mark), in_code: (.in_code != $is_mark)};
            (if $line.key > 0 then "" else empty end),
            (if .is_code then " " + $line.value else ($line.value | outside_code) end)
        )
    ' "$1"
}

# The file an import stands for, seen from the file that holds it; fails for one that cannot be filled in.
#   find_import <project root> <file> <import>
find_import() {
    local folder= path
    case $3 in /*) return 1 ;; esac
    case $2 in */*) folder=${2%/*}/ ;; esac
    path=$(plain_path "$folder$3") && find_inside "$1" "$path"
}

# The path without its . and .. parts; fails for one that leads out of the project.
plain_path() {
    local rest=$1/ part plain=
    while [ -n "$rest" ]; do
        part=${rest%%/*}
        rest=${rest#*/}
        case $part in
            '' | .) ;;
            ..)
                [ -n "$plain" ] || return 1
                case $plain in */*) plain=${plain%/*} ;; *) plain= ;; esac
                ;;
            *) plain=${plain:+$plain/}$part ;;
        esac
    done
    printf '%s\n' "$plain"
}

# The file the path stands for, also through links; fails for one that is not there, that lies outside the project, or
# whose name holds a character that means something to the shell.
#   find_inside <project root> <path>
find_inside() {
    local root=$1 path=$2 folder=. real link
    case $path in '' | *[!A-Za-z0-9._/+-]*) return 1 ;; esac
    case $path in */*) folder=${path%/*} ;; esac
    [ -f "./$path" ] && real=$(cd "./$folder" 2> /dev/null && pwd -P) || return 1
    case "$real/" in "$root"/*) ;; *) return 1 ;; esac
    link=$(readlink "./$path") || link=
    case $link in
        '') printf '%s\n' "$path" ;;
        /*) return 1 ;;
        *) path=$(plain_path "$folder/$link") && find_inside "$root" "$path" ;;
    esac
}
