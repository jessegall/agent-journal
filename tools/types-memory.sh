#!/bin/sh
# Gives this checkout what PHPStan remembers of the types, copied from the checkout of this repository that was checked as a
# whole last, so a new worktree only checks what differs. A memory of its own stays, unless the settings of PHPStan changed
# since, as it is of no use then. It is a copy and no link, as two runs that write one memory break it.
#   sh tools/types-memory.sh
set -eu

MEMORY=storage/framework/cache/phpstan

main() {
    local root newest
    root=$(git rev-parse --show-toplevel)
    ! has_own_memory "$root" || { echo "The types start from what this checkout knows."; return 0; }
    newest=$(print_newest_memory "$root")
    [ -n "$newest" ] || { echo "No checkout remembers the types, so the first check looks at every file."; return 0; }
    rm -rf -- "$root/$MEMORY" "$root/$MEMORY.new"
    mkdir -p "$(dirname "$root/$MEMORY")"
    copy_folder "$newest" "$root/$MEMORY.new"
    mv "$root/$MEMORY.new" "$root/$MEMORY"
    echo "The types start from what ${newest%/"$MEMORY"} knows."
}

# Whether the checkout has a memory made with the settings it has now.
has_own_memory() {
    [ -n "$(find "$1/$MEMORY/resultCache.php" -newer "$1/phpstan.neon" 2> /dev/null)" ]
}

# The folder of the newest full memory of another checkout; nothing when none has one. One that is much smaller than the
# largest comes from a check of a few files.
print_newest_memory() {
    local largest
    largest=$(list_memories "$1" | while read -r file; do wc -c < "$file"; done | sort -n | tail -n 1)
    list_memories "$1" | while read -r file; do
        [ "$(wc -c < "$file")" -lt $((largest * 9 / 10)) ] || printf '%s\0' "$file"
    done | xargs -0 ls -t 2> /dev/null | sed -n '1s#/resultCache.php$##p'
}

# The file that holds the memory of each other checkout of this repository.
list_memories() {
    git worktree list --porcelain | sed -n 's/^worktree //p' | while read -r checkout; do
        [ "$checkout" = "$1" ] || [ ! -f "$checkout/$MEMORY/resultCache.php" ] || echo "$checkout/$MEMORY/resultCache.php"
    done
}

# Copies a folder without taking room for it on a disk that can, such as that of a Mac.
copy_folder() {
    cp -cR "$1" "$2" 2> /dev/null || cp -R --reflink=auto "$1" "$2" 2> /dev/null || cp -R "$1" "$2"
}

main "$@"
