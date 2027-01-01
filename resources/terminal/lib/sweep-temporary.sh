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
    local root project fields clean='' previous='' answer cleared=0 clean_total=0 previous_total cache_note="$1/.cache-cleared"
    root=$(print_temporary_root)
    project=$(HOME=/dev/null jq -rn --arg folder "${1%/.journal/*}" '$folder | @uri')
    fields="chatProject=$project&chatKilobytes=$(print_kilobytes "$1")"
    [ ! -d "$root" ] || fields="$fields&temporaryKilobytes=$(print_kilobytes "$root")"
    fields="$fields$(print_disk_fields "$1")"
    if command -v print_clearable_clean_copies > /dev/null; then
        clean=$(cache_size_rows "$(print_clearable_clean_copies)" .ready)
        [ ! -d "$CLEAN_COPIES" ] || clean_total=$(print_kilobytes "$CLEAN_COPIES")
    fi
    previous=$(cache_size_rows "$(print_previous_clients "$2" clearable)")
    previous_total=$(sum_cache_sizes "$(cache_size_rows "$(print_previous_clients "$2" all)")")
    [ ! -f "$cache_note" ] || read -r cleared < "$cache_note"
    fields="$fields&cleanCopiesKilobytes=$clean_total&cleanCopiesClearableKilobytes=$(sum_cache_sizes "$clean")"
    fields="$fields&previousVersionsKilobytes=$previous_total&previousVersionsClearableKilobytes=$(sum_cache_sizes "$previous")"
    fields="$fields&cacheClearedAt=$cleared"
    # Keep the last successful measurement when the Journal is temporarily unavailable.
    answer=$(request_journal "$2" "$fields") || return 1
    clear_reported_caches "$answer" "$clean" "$previous" "$cache_note" && : > "$1/.temporary-measured"
}

# The previous clients in the installed folder and the one for this journal's address.
print_previous_clients() {
    local origin=$1 mode=$2 installed="${XDG_DATA_HOME:-$HOME/.local/share}/journal" sent='' root current before folder version
    local programs=''
    if command -v print_updates_folder > /dev/null; then
        sent=$(print_updates_folder "$origin")
    fi
    [ -f "$installed/current" ] || { [ -n "$sent" ] && [ -f "$sent/current" ]; } || return 0
    if [ "$mode" = clearable ]; then
        read_sweep_processes || return 0
        programs=$PROCESSES
    fi
    set --
    for root in "$installed" "$sent"; do
        [ -d "$root" ] || continue
        current='' before=''
        read -r current < "$root/current" || continue
        [ -n "$current" ] || continue
        [ ! -f "$root/before" ] || read -r before < "$root/before"
        for folder in "$root"/*; do
            [ -f "$folder/launcher.sh" ] && [ ! -L "$folder" ] || continue
            version=${folder##*/}
            case "$version" in *[!0-9a-f]* | "$current") continue ;; esac
            case "${#version}" in 40 | 64) ;; *) continue ;; esac
            if [ "$mode" = clearable ]; then
                [ "${folder##*/}" != "$before" ] && [ "$folder" != "$JOURNAL_BUNDLE" ] || continue
                case "$programs" in *"$folder/"*) touch -c "$folder"; continue ;; esac
            fi
            set -- "$@" "$folder"
        done
    done
    [ "$#" -gt 0 ] || return 0
    if [ "$mode" = clearable ]; then
        find "$@" -prune -mmin +60 -print
    else
        printf '%s\n' "$@"
    fi
}

# Reports the sizes of the supplied folders in oldest-first order.
cache_size_rows() {
    local folder paths=$1 suffix=${2:-}
    set --
    while IFS= read -r folder; do
        folder=${folder%"$suffix"}
        [ -d "$folder" ] && set -- "$@" "$folder"
    done << FOLDERS
$(cache_sorted_folders "$paths" "$suffix")
FOLDERS
    [ "$#" -eq 0 ] || du -sk "$@" 2> /dev/null
}

# Sorts the measured folders from oldest to newest without splitting spaces in paths.
cache_sorted_folders() {
    local folder paths=$1 suffix=$2
    set --
    while IFS= read -r folder; do
        [ -d "$folder" ] && set -- "$@" "$folder$suffix"
    done << FOLDERS
$paths
FOLDERS
    [ "$#" -eq 0 ] || ls -dtr -- "$@"
}

# The total in KiB of a du report.
sum_cache_sizes() {
    local size folder total=0
    while read -r size folder; do
        case "$size" in '' | *[!0-9]*) continue ;; esac
        total=$((total + size))
    done << SIZES
$1
SIZES
    printf '%s\n' "$total"
}

# Clears only candidates measured on this machine in this round.
clear_reported_caches() {
    local targets copies versions requested
    case "$1" in *'"cacheToClear"'*) ;; *) return 0 ;; esac
    targets=$(printf '%s\n' "$1" | HOME=/dev/null jq -r '
        (objects | .cacheToClear | objects) as $clear |
        [$clear["clean-copies"], $clear["previous-versions"], $clear.requestedAt] |
        map(if type == "number" and . >= 0 then floor else 0 end) | @tsv
    ') || return 1
    read -r copies versions requested << TARGETS
$targets
TARGETS
    clear_cache_rows "${copies:-0}" "$2" remove_clean_cache_copy || return 1
    clear_cache_rows "${versions:-0}" "$3" remove_previous_client || return 1
    [ "${requested:-0}" -eq 0 ] || printf '%s\n' "$requested" > "$4"
}

# Stops when the requested size of measured cache has been removed.
clear_cache_rows() {
    local remaining=$1 size folder tab
    [ "$remaining" -gt 0 ] || return 0
    tab=$(printf '\t')
    while IFS="$tab" read -r size folder; do
        case "$size" in '' | *[!0-9]*) continue ;; esac
        "$3" "$folder" || return 1
        [ ! -d "$folder" ] || continue
        remaining=$((remaining - size))
        [ "$remaining" -gt 0 ] || return 0
    done << SIZES
$2
SIZES
}

# Rechecks the active client's directory before removing an earlier one.
remove_previous_client() {
    local current before='' root=${1%/*} PROCESSES=''
    read -r current < "$root/current" || return 0
    [ ! -f "$root/before" ] || read -r before < "$root/before"
    case "${1##*/}" in "$current" | "$before") return 0 ;; esac
    [ "$1" != "$JOURNAL_BUNDLE" ] && [ ! -L "$1" ] || return 0
    [ -n "$(find "$1" -prune -mmin +60 2> /dev/null)" ] || return 0
    read_sweep_processes || return 0
    case "$PROCESSES" in *"$1/"*) return 0 ;; esac
    rm -rf -- "$1"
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
