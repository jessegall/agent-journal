#!/bin/sh
# Backs up SOURCE into BACKUPS/NAME.tar.age, encrypted with a key made for this backup alone, and prints key, location,
# digest and disk; prints refused <reason> [detail] when it cannot be saved whole or the backups disk lacks the capacity.
set -eu

main() {
    local key recipient location
    refuse_unwritable_backups "$BACKUPS" || return 0
    refuse_unsaved_files "$SOURCE" || return 0
    refuse_without_capacity "$SOURCE" "$BACKUPS" || return 0
    key=$(make_key)
    recipient=$(printf '%s\n' "$key" | age-keygen -y)
    location="$NAME.tar.age"
    write_archive "$SOURCE" "$BACKUPS/$location" "$recipient" || { echo "refused unsaved"; return 0; }
    echo "key $key"
    echo "location $location"
    echo "digest $(sha256sum "$BACKUPS/$location" | cut -d ' ' -f 1)"
    echo "disk $(find_disk "$SOURCE" "$BACKUPS")"
}

# A Git LFS pointer, or a submodule whose Git folder lies outside the folder, cannot be saved whole: name the first.
# The backups folder must take the archive, as the user the container runs as.
refuse_unwritable_backups() {
    [ -w "$1" ] || { echo "refused unwritable"; return 1; }
}

refuse_unsaved_files() {
    local found
    found=$(grep -rlI --exclude-dir=.git '^version https://git-lfs.github.com/spec/v1' "$1" 2>/dev/null | head -n 1 || true)
    [ -z "$found" ] || { echo "refused lfs ${found#"$1"/}"; return 1; }
    found=$(find "$1" -mindepth 2 -name .git -type f | while read -r gitfile; do outside_submodule "$1" "$gitfile"; done | head -n 1)
    [ -z "$found" ] || { echo "refused submodule $found"; return 1; }
}

# The submodule's folder when the Git folder its .git file names lies outside the root.
outside_submodule() {
    local folder gitdir
    folder=$(dirname "$2")
    gitdir=$(cd "$folder" && cd "$(sed -n 's/^gitdir: //p' .git)" 2>/dev/null && pwd -P) || gitdir=/missing
    case "$gitdir" in
        "$1"/*) ;;
        *) printf '%s\n' "${folder#"$1"/}" ;;
    esac
}

# The backups disk must hold at least as much as the folder takes now.
refuse_without_capacity() {
    local needed free
    needed=$(du -sk "$1" | cut -f 1)
    free=$(df -Pk "$2" | sed -n 2p | tr -s ' ' | cut -d ' ' -f 4)
    [ "$needed" -le "$free" ] || { echo "refused no_capacity $(((needed - free) * 1024))"; return 1; }
}

# A new age key, its secret line only.
make_key() {
    age-keygen 2>/dev/null | grep '^AGE-SECRET-KEY-'
}

# Every file, folder, mode and link of the folder, its whole .git too, encrypted; a file tar cannot read fails it.
write_archive() {
    local failed
    failed=/tmp/archive-failed
    { tar -C "$1" -cpf - . || touch "$failed"; } | age -r "$3" > "$2.partial"
    [ ! -e "$failed" ] || { rm -f "$2.partial"; return 1; }
    mv "$2.partial" "$2"
}

# same when the backups lie on the disk of the folder, other when not, unknown when a disk cannot be read.
find_disk() {
    local source backups
    source=$(stat -c %d "$1" 2> /dev/null) || { echo unknown; return 0; }
    backups=$(stat -c %d "$2" 2> /dev/null) || { echo unknown; return 0; }
    if [ "$source" = "$backups" ]; then echo same; else echo other; fi
}

main "$@"
