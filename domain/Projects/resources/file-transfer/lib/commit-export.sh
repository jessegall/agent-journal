# Writes the files of one commit of the store into a folder, without history. It prints missing, unsafe with the first
# refused path, too-large, or exported with the bytes of the files.

# The files of COMMIT from STORE in OUT, each as Git stores it. A link, a submodule or a path that leaves the folder
# refuses all of it, and so do more than COMMIT_FILES_LIMIT files and folders or COMMIT_BYTES_LIMIT bytes, before
# anything is written.
export_commit() {
    local repository listing bytes
    repository=$(run_git_over file -C "$STORE" rev-parse --absolute-git-dir) || { echo missing; return 0; }
    run_git_over file --git-dir="$repository" cat-file -e "$COMMIT^{commit}" 2> /dev/null || { echo missing; return 0; }
    listing=$(mktemp "${TMPDIR:-/tmp}/journal-tree.XXXXXX")
    run_git_over file -c core.quotePath=false --git-dir="$repository" ls-tree -r -t -l --full-tree "$COMMIT" \
        | head -n "$((COMMIT_FILES_LIMIT + 1))" > "$listing"
    bytes=$(total_of_safe_entries < "$listing") || {
        case $? in
            2) echo too-large ;;
            *) echo "unsafe $bytes" ;;
        esac
        rm -f "$listing"
        return 0
    }
    write_as_stored "$repository" "$listing.git" || return 1
    rm -rf "$listing" "$listing.git"
    echo "exported $bytes"
}

# Writes COMMIT of the first repository into OUT through an empty one at the second path, whose attributes overrule
# those of the commit: no $Id$, line ending, encoding or filter changes a file.
write_as_stored() {
    local objects format
    objects=$(run_git_over file --git-dir="$1" rev-parse --path-format=absolute --git-path objects) || return 1
    format=$(run_git_over file --git-dir="$1" rev-parse --show-object-format) || return 1
    run_git_over file init -q --bare --template= --object-format="$format" "$2" || return 1
    mkdir -p "$2/info"
    echo '* -text -eol -ident -filter -working-tree-encoding' > "$2/info/attributes"
    GIT_OBJECT_DIRECTORY="$objects" run_git_over file --git-dir="$2" read-tree "$COMMIT" || return 1
    GIT_OBJECT_DIRECTORY="$objects" run_git_over file --git-dir="$2" --work-tree="$OUT" checkout-index -a
}

# The bytes of the tree listing in blocks of 4 KB: a file counted each time it stands in the tree, a folder as one. Status 1
# prints the first path that is refused, status 2 says the files and folders or the bytes are over their limit.
total_of_safe_entries() {
    local mode type object size path total=0 files=0
    while read -r mode type object size path; do
        case "$mode" in
            100644 | 100755) ;;
            040000) size=4096 ;;
            *) printf '%s\n' "$path"; return 1 ;;
        esac
        case "/$path/" in
            */../* | */./* | *//* | /\"*) printf '%s\n' "$path"; return 1 ;;
        esac
        files=$((files + 1))
        # Each entry takes whole blocks of 4 KB on the disk, an empty file one as well.
        [ "$size" -gt 0 ] || size=1
        total=$((total + (size + 4095) / 4096 * 4096))
        if [ "$files" -gt "$COMMIT_FILES_LIMIT" ] || [ "$total" -gt "$COMMIT_BYTES_LIMIT" ]; then
            return 2
        fi
    done
    printf '%s\n' "$total"
}
