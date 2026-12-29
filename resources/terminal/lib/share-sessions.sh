# Lets the folders of chats that hold the same session hold its file only once, for the check in end-commands.sh. Each
# run of a chat has a folder, and an older one holds the first part of what a newer one goes on with. No name goes, so a
# program that looks in an older folder still finds its file there.

# Only files of more than this many blocks of 512 bytes are looked at, so 256 KB and up.
SHARED_BLOCKS=511
# The most folders one look goes through, as each file is compared with the longer one.
SHARED_FOLDERS_LIMIT=20

# Goes once through each folder nothing runs in: share_left_sessions <folder of the chats>
share_left_sessions() {
    local folder count=0
    list_unshared_chats "$1" | while IFS= read -r folder; do
        share_sessions "$1" "$folder"
        : > "$folder/.sessions-shared"
        count=$((count + 1))
        [ "$count" -lt "$SHARED_FOLDERS_LIMIT" ] || return 0
    done
}

# The folders nothing runs in that no look went through yet.
list_unshared_chats() {
    local chats=$1 root folder
    set --
    for root in "$chats"/*/projects/ "$chats"/*/sessions/; do
        [ -d "$root" ] || continue
        folder=${root%/*/}
        [ -e "$folder/.sessions-shared" ] || set -- "$@" "$folder"
    done
    [ "$#" -gt 0 ] && read_sweep_processes || return 0
    find "$@" -prune -mmin +10 2> /dev/null | sort -u | while IFS= read -r folder; do
        ! is_chat_running "$PROCESSES" "$folder" && printf '%s\n' "$folder"
    done
}

# Has each file of the folder that a longer one starts with stand for that one: share_sessions <folder of the chats> <chat>
share_sessions() {
    local file longer
    list_shared_files "$1" "$2" | while IFS="$(printf '\t')" read -r file longer; do
        # The name goes to the longer file in one step, so there is no moment without a file.
        ln -- "$longer" "$file.shared" 2> /dev/null && mv -f -- "$file.shared" "$file" || rm -f -- "$file.shared"
    done
}

# Each file of the folder that can stand for a longer one, with that one behind a tab.
#   list_shared_files <folder of the chats> <chat folder>
list_shared_files() {
    local name longer
    (cd "$2" && find projects sessions -type f -size "+$SHARED_BLOCKS" 2> /dev/null) | while IFS= read -r name; do
        longer=$(print_longest_file "$1" "$name")
        ! is_same_file "$2/$name" "$longer" || continue
        is_start_of "$2/$name" "$longer" && printf '%s\t%s\n' "$2/$name" "$longer"
    done
}

# The longest file with this name in any of the folders, of equal ones always the same.
print_longest_file() {
    # shellcheck disable=SC2012
    ls -S -- "$1"/*/"$2" 2> /dev/null | head -n 1
}

is_same_file() {
    [ -n "$(find "$1" -prune -samefile "$2" 2> /dev/null)" ]
}

# Whether the first file can stand for the second: a session of which the second holds each byte and goes on, or else a
# file with the same bytes.
is_start_of() {
    case "$1" in
        *.jsonl) is_newest_session "$1" && head -c "$(wc -c < "$1")" "$2" | cmp -s - "$1" ;;
        *) cmp -s "$1" "$2" ;;
    esac
}

# A run that goes on takes the newest session of the folder of the last one, and the shared file has the time of the
# longer one. So only the newest may get a later time.
is_newest_session() {
    # shellcheck disable=SC2012
    [ "$(ls -t -- "${1%/*}"/*.jsonl | head -n 1)" = "$1" ]
}
