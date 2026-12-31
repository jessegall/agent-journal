#!/bin/sh
# Names what the journal's images are built from in one number, so an image is used only for the files it was made of.

# The digest over .dockerignore and every file, link and right to run under what it names to take along, also what it
# leaves out again; fails without that file, with a
# pattern among what it takes along, or when one cannot be read: print_image_inputs_digest <release folder>
print_image_inputs_digest() {
    local tool
    [ -f "$1/.dockerignore" ] || return 1
    # Docker takes what a pattern names and the listing below would not.
    [ -z "$(sed -n '/^!.*[*?[]/p' "$1/.dockerignore")" ] || return 1
    tool='shasum -a 256'
    ! command -v sha256sum > /dev/null 2>&1 || tool=sha256sum
    (
        cd "$1" || return 1
        sums=$(list_image_inputs f | LC_ALL=C sort | hash_in_batches "$tool") || return 1
        {
            printf '%s\n' "$sums"
            list_image_inputs f -perm -u+x | LC_ALL=C sort | sed 's/^/runs /'
            list_image_inputs l | LC_ALL=C sort | while IFS= read -r link; do
                printf 'link %s %s\n' "$link" "$(readlink "$link")"
            done
        } | $tool | cut -d ' ' -f 1
    )
}

# Hashes the files named one a line, a few hundred to a run of the tool: hash_in_batches <tool>
hash_in_batches() {
    local tool=$1 path
    set --
    while IFS= read -r path; do
        set -- "$@" "$path"
        if [ $# -ge 200 ]; then
            $tool "$@" || return 1
            set --
        fi
    done
    [ $# -eq 0 ] || $tool "$@"
}

# What is of one type in the folders and files .dockerignore names to take along: list_image_inputs <type> [find test...]
list_image_inputs() {
    local type=$1 path
    shift
    { echo .dockerignore && sed -n 's/^!//p' .dockerignore; } | while IFS= read -r path; do
        [ ! -e "$path" ] || find "$path" -type "$type" "$@"
    done
}
