# Copies the extra files of a project into a new copy of it. Sourced by prepare.sh for a copy in a volume and by the
# terminals for a copy on a user's machine. What is copied may hold keys, so nothing of it is ever printed.

# Copies each file the project's folder holds and the copy's Git ignores, never through a link and never over a file the
# copy has: copy_extra_files <project folder> <copy> <paths, one on each line>
copy_extra_files() {
    local path
    printf '%s\n' "$3" | while IFS= read -r path; do
        stays_in_folder "$1" "$path" && stays_in_folder "$2" "$path" || continue
        [ -f "$1/$path" ] && [ ! -e "$2/$path" ] || continue
        git -C "$2" check-ignore -q -- "$path" > /dev/null 2>&1 || continue
        mkdir -p -- "$(dirname -- "$2/$path")" > /dev/null 2>&1 &&
            cp -p -- "$1/$path" "$2/$path" > /dev/null 2>&1 || :
    done
}

# Whether the path stays in the folder: relative, outside Git's and the journal's own folders, with no link on its way:
#   stays_in_folder <folder> <path>
stays_in_folder() {
    local folder=$1 rest=$2
    case "/$rest/" in //* | *//* | */../* | */./* | */.git/* | */.journal/* | *\\*) return 1 ;; esac
    while :; do
        folder="$folder/${rest%%/*}"
        [ ! -L "$folder" ] || return 1
        [ "$rest" != "${rest#*/}" ] || return 0
        rest=${rest#*/}
    done
}
