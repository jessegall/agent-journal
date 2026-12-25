#!/bin/sh
# Gives this checkout what PHPStan remembers of the types, copied from the checkout of this repository that remembers the
# most, so a new worktree only checks what differs. A checkout with a memory of its own keeps it; it is a copy and no
# link, as two runs that write one memory break it. Every checkout has the same path in its container, so it fits.
#   sh tools/types-memory.sh
set -eu

MEMORY=storage/framework/cache/phpstan

main() {
    local root largest
    root=$(git rev-parse --show-toplevel)
    [ ! -f "$root/$MEMORY/resultCache.php" ] || return 0
    largest=$(print_largest_memory)
    [ -n "$largest" ] || return 0
    echo "The types start from what ${largest%/"$MEMORY"} knows."
    rm -rf -- "$root/$MEMORY" "$root/$MEMORY.new"
    mkdir -p "$(dirname "$root/$MEMORY")"
    copy_folder "$largest" "$root/$MEMORY.new"
    mv "$root/$MEMORY.new" "$root/$MEMORY"
}

# The folder of the largest memory among the checkouts of this repository, as one of a few files only is small; nothing
# when none has one.
print_largest_memory() {
    git worktree list --porcelain | sed -n 's/^worktree //p' | while read -r checkout; do
        [ ! -f "$checkout/$MEMORY/resultCache.php" ] || printf '%s\0' "$checkout/$MEMORY/resultCache.php"
    done | xargs -0 ls -S 2> /dev/null | sed -n '1s#/resultCache.php$##p'
}

# Copies a folder without taking room for it on a disk that can, such as that of a Mac.
copy_folder() {
    cp -cR "$1" "$2" 2> /dev/null || cp -R --reflink=auto "$1" "$2" 2> /dev/null || cp -R "$1" "$2"
}

main "$@"
