# Which files of a project may travel between a machine and the journal, for both sides of a transfer.

# Whether a path of the list lies in the .journal folder or names a private file in any folder; both lists hold one on
# each line: hold_private_path <paths> <names of private files>
hold_private_path() {
    local names
    printf '%s\n' "$1" | grep -q '^\.journal/' && return 0
    names=$(printf '%s\n' "$2" | grep -v '^$') || return 1
    printf '%s\n' "$1" | sed 's|.*/||' | grep -qxF -e "$names"
}

# Of the paths on the standard input those that are there, seen from the working folder; a link counts by itself.
keep_existing_paths() {
    local path
    while IFS= read -r path; do
        if [ -e "$path" ] || [ -L "$path" ]; then
            printf '%s\n' "$path"
        fi
    done
}
