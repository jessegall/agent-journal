# Removes expired temporary folders and reports the total sizes of the chat and temporary folders to the Journal.

# The minutes a folder stands after its last use, as a chat that goes on finds it again.
TEMPORARY_KEPT_MINUTES=1440

# A folder in use is marked as used now, so its day starts at the end of its use, also when that is a crash.
sweep_temporary_folders() {
    local entry root
    root=$(print_temporary_root)
    for entry in "$root"/*; do
        [ -e "$entry" ] || continue
        case "$entry" in
            *.run) [ -e "${entry%.run}" ] || rm -f -- "$entry" ;;
            *)
                read_sweep_processes || return 0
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
    matches_program "$PROCESSES" "$pid" "$CHAT_LAUNCHER_PATTERN"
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
    root=$(print_temporary_root)
    project=$(HOME=/dev/null jq -rn --arg folder "${1%/.journal/*}" '$folder | @uri')
    fields="chatProject=$project&chatKilobytes=$(print_kilobytes "$1")"
    [ ! -d "$root" ] || fields="$fields&temporaryKilobytes=$(print_kilobytes "$root")"
    fields="$fields$(print_disk_fields "$1")"
    # Keep the last successful measurement when the Journal is temporarily unavailable.
    request_journal "$2" "$fields" > /dev/null && : > "$1/.temporary-measured"
}

# The size of the disk under the folder and what is free on it, as fields of the report; nothing when df says nothing.
print_disk_fields() {
    local header name total used free rest
    { read -r header; read -r name total used free rest; } << DISK
$(df -Pk "$1" 2> /dev/null)
DISK
    case "$total$free" in ''|*[!0-9]*) return 0 ;; esac
    printf '&diskTotalKilobytes=%s&diskFreeKilobytes=%s' "$total" "$free"
}

# What the folder takes, with a file that stands in it under several names counted once.
print_kilobytes() {
    local size rest
    read -r size rest << SIZE
$(du -sk "$1" 2> /dev/null)
SIZE
    printf '%s' "$size"
}
