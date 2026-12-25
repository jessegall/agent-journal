# Removes the temporary folders of chats nobody uses any more, for the check in end-commands.sh, and tells the journal how
# much they hold. It uses temporary-folder.sh.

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

# Tells the journal once an hour how much the folders hold: report_temporary_size <folder of the chats> <origin>
report_temporary_size() {
    local root size
    root=$(print_temporary_root)
    [ -d "$root" ] && [ -z "$(find "$1/.temporary-measured" -prune -mmin "-$TEMPORARY_MEASURE_MINUTES" 2> /dev/null)" ] ||
        return 0
    : > "$1/.temporary-measured"
    size=$(du -sk "$root" 2> /dev/null | cut -f 1)
    [ -z "$size" ] || request_journal "$2" "temporaryKilobytes=$size" > /dev/null
}
