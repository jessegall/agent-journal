# The temporary folder of a chat, for its driver and all it starts. It lies outside the chat folder, as some programs take
# no long path, and in one place for all chats, so what stays behind is found.

# Where the temporary folders of all chats on this computer stand.
print_temporary_root() {
    printf '%s/.local/share/journal/tmp\n' "$HOME"
}

# Has all this script keeps for a moment stand there too; without a home to write in it stays with the system's folder.
use_temporary_root() {
    local root
    root=$(print_temporary_root)
    (umask 077 && mkdir -p "$root") 2> /dev/null || return 0
    export TMPDIR="$root"
}

# Names the folder of the chat: that of the run it goes on from, whose files it finds again, or else one after its own run.
#   name_temporary_folder <chat folder> <folder of the chats> <earlier run or nothing>
name_temporary_folder() {
    local name=
    case "$3" in '' | *[!0-9A-Za-z]*) ;; *) name=$(read_temporary_name "$2/$3") ;; esac
    printf '%s\n' "${name:-$(printf '%s' "${1##*/}" | tail -c 10)}" > "$1/temporary"
}

# The name of the chat's folder; nothing for a chat of an older client.
read_temporary_name() {
    local line
    [ -f "$1/temporary" ] || return 0
    while IFS= read -r line || [ -n "$line" ]; do
        case "$line" in '' | *[!0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz]*) continue ;; esac
        printf '%s\n' "$line"
        return 0
    done 2> /dev/null < "$1/temporary"
}

# Makes the folder and has every program from here on use it; the file beside it says which journal command does.
#   enter_temporary_folder <chat folder>
enter_temporary_folder() {
    local name folder
    name=$(read_temporary_name "$1")
    [ -n "$name" ] || return 0
    folder=$(print_temporary_root)/$name
    (umask 077 && mkdir -p "$folder" && touch "$folder" && printf '%s\n' "$$" > "$folder.run") 2> /dev/null || return 0
    export TMPDIR="$folder"
}

# Goes back to the temporary folder from before the driver. That of the chat stays for a day, for when it goes on.
#   leave_temporary_folder <the folder from before, or nothing>
leave_temporary_folder() {
    [ -z "${TMPDIR:-}" ] || rm -f -- "$TMPDIR.run"
    if [ -n "$1" ]; then export TMPDIR="$1"; else unset TMPDIR; fi
}
