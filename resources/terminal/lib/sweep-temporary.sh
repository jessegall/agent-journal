# Removes the temporary folders of chats nobody uses any more, for the check in end-commands.sh, and tells the journal how
# much they and the folders of the chats hold. It uses temporary-folder.sh.

# The minutes a folder stands after its last use, as a chat that goes on finds it again.
TEMPORARY_KEPT_MINUTES=1440
# The minutes between two measurements.
TEMPORARY_MEASURE_MINUTES=60

# A folder in use is marked as used now, so its day starts at the end of its use, also when that is a crash.
sweep_temporary_folders() {
    local entry root
    root=$(print_temporary_root)
    for entry in "$root"/*; do
        [ -e "$entry" ] || continue
        case "$entry" in
            *.run) [ -e "${entry%.run}" ] || rm -f -- "$entry" ;;
            *)
                if is_temporary_used "$entry"; then
                    touch -c -- "$entry"
                elif [ -n "$(find "$entry" -prune -mmin "+$TEMPORARY_KEPT_MINUTES" 2> /dev/null)" ]; then
                    rm -rf -- "$entry" "$entry.run"
                fi
                ;;
        esac
    done
}

# Whether the journal command the folder was made for still runs.
is_temporary_used() {
    local pid
    pid=$(cat "$1.run" 2> /dev/null)
    [ -n "$pid" ] && printf '%s\n' "$PROCESSES" | grep "^$pid .*launcher\.sh" > /dev/null
}

# Removes the temporary folder of a chat that is done: remove_temporary_folder <chat folder>
remove_temporary_folder() {
    local name folder
    name=$(read_temporary_name "$1")
    [ -n "$name" ] || return 0
    folder=$(print_temporary_root)/$name
    is_temporary_used "$folder" || rm -rf -- "$folder" "$folder.run"
}

# Sends the journal once an hour how much the temporary folders hold, and how much those of the chats.
#   send_folder_sizes <folder of the chats> <origin>
send_folder_sizes() {
    local root project fields
    [ -z "$(find "$1/.temporary-measured" -prune -mmin "-$TEMPORARY_MEASURE_MINUTES" 2> /dev/null)" ] || return 0
    : > "$1/.temporary-measured"
    root=$(print_temporary_root)
    project=$(jq -rn --arg folder "${1%/.journal/*}" '$folder | @uri')
    fields="chatProject=$project&chatKilobytes=$(print_kilobytes "$1")"
    [ ! -d "$root" ] || fields="$fields&temporaryKilobytes=$(print_kilobytes "$root")"
    # A journal that did not hear it, such as during an update, hears it at the next look.
    request_journal "$2" "$fields" > /dev/null || rm -f -- "$1/.temporary-measured"
}

# What the folder takes, with a file that stands in it under several names counted once.
print_kilobytes() {
    du -sk "$1" 2> /dev/null | cut -f 1
}
