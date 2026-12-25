# Lets a new chat folder hold the session of an earlier run without taking its room once more.

# Gives every file of a folder the same name in another. Both names stand for the one file; only where the file system has
# no such links is it copied: link_files <folder> <new folder>
link_files() {
    # The small scripts fill in their own words.
    # shellcheck disable=SC2016
    (
        cd "$1" || exit 1
        find . -type d -exec sh -c '
            to=$1
            shift
            for folder; do mkdir -p -- "$to/$folder" || exit 1; done
        ' - "$2" {} + || exit 1
        find . -type f -exec sh -c '
            to=$1
            shift
            for file; do ln -- "$file" "$to/$file" 2> /dev/null || cp -- "$file" "$to/$file" || exit 1; done
        ' - "$2" {} +
    )
}
