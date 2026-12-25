# Lets a new chat folder hold the session of an earlier run without taking its room once more.

# Gives every file of a folder the same name in another. Both names stand for the one file; only where the file system has
# no such links is it copied: link_files <folder> <new folder>
link_files() {
    local name
    (
        cd "$1" || exit 1
        find . -type d | while IFS= read -r name; do
            mkdir -p -- "$2/$name" || exit 1
        done || exit 1
        find . -type f | while IFS= read -r name; do
            ln -- "$name" "$2/$name" 2> /dev/null || cp -- "$name" "$2/$name" || exit 1
        done
    )
}
