# The folders the user linked on this machine, noted beside the installed clients, outside every project: one line each with
# the folder, the journal's name in it and the journal's address, apart by tabs.
#   . lib/linked-folders.sh

print_linked_folders_file() {
    printf '%s/journal/linked-folders\n' "${XDG_DATA_HOME:-$HOME/.local/share}"
}

# The address the folder was linked to under the journal's name; nothing when it was not linked here.
read_linked_origin() {
    local folder name origin tab
    tab=$(printf '\t')
    [ -f "$(print_linked_folders_file)" ] || return 0
    while IFS=$tab read -r folder name origin; do
        if [ "$folder" = "$1" ] && [ "$name" = "$2" ]; then
            printf '%s\n' "$origin"
            return 0
        fi
    done < "$(print_linked_folders_file)"
}

# Notes that the user linked the folder to the journal at the address, in place of what was noted for it before.
note_linked_folder() {
    local file folder name origin tab
    tab=$(printf '\t')
    [ "$(printf '%s' "$1$2$3" | LC_ALL=C tr -d '[:cntrl:]')" = "$1$2$3" ] || return 1
    file=$(print_linked_folders_file)
    (
        umask 077
        mkdir -p "${file%/*}" && : >> "$file" || exit 1
        while IFS=$tab read -r folder name origin; do
            [ "$folder" = "$1" ] && [ "$name" = "$2" ] || printf '%s\t%s\t%s\n' "$folder" "$name" "$origin"
        done < "$file" > "$file.new.$$"
        printf '%s\t%s\t%s\n' "$1" "$2" "$3" >> "$file.new.$$" && mv -f "$file.new.$$" "$file"
    )
}
