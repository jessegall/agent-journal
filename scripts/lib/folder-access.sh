#!/bin/sh
# Shared by the folder access script, the installer and the update: which folders the agents' Docker may be given, how a
# folder is known again after it was given, and where that is kept.
#   . scripts/lib/settings.sh; . scripts/lib/folder-access.sh

# What the machine keeps about the given folders, which no container mounts, and the copies the journal reads.
STATE=.update/folders
REPORTS=storage/installation/reports/folders

# Fails with why for a folder the agents' Docker must never be given: one that is no real folder, the home folder or one above
# it, a hidden one in the home folder, which may hold keys, the installation's own folder or one inside it, or a system folder (JOURNAL_SYSTEM_FOLDERS names them in a test).
require_shareable_folder() {
    local folder=$1 installation=$2 protected
    case "$folder" in
        /?*) ;;
        *) print_text access.not_full_path && return 1 ;;
    esac
    [ "$(printf '%s' "$folder" | LC_ALL=C tr -d '[:cntrl:]"\\')" = "$folder" ] || { print_text access.odd_name && return 1; }
    [ ! -L "$folder" ] || { print_text access.link && return 1; }
    [ -d "$folder" ] || { print_text access.missing && return 1; }
    case "$HOME/" in "$folder"/*) print_text access.holds_home && return 1 ;; esac
    case "$folder" in "$HOME"/.*) print_text access.hidden && return 1 ;; esac
    for protected in "$installation" ${JOURNAL_SYSTEM_FOLDERS:-/etc /var /run /tmp /usr /bin /sbin /System /Library /private /Applications}; do
        if overlap_folders "$folder" "$protected"; then
            print_text access.protected folder "$protected" && return 1
        fi
    done
}

# Whether one folder is the other or lies inside it.
overlap_folders() {
    case "$1/" in "$2/"*) return 0 ;; esac
    case "$2/" in "$1/"*) return 0 ;; esac
    return 1
}

# The device and inode of the folder, which stay the same while it is not replaced by another one.
read_file_identity() {
    stat -c '%d:%i' "$1" 2>/dev/null || stat -f '%d:%i' "$1"
}

prepare_folder_state() {
    mkdir -p "$STATE/claimed" "$STATE/earlier" "$REPORTS"
    chmod 755 "$REPORTS"
}

# Gives the journal a copy of a file it reads: publish <name> <file>
publish() {
    cp "$2" "$REPORTS/$1.next"
    chmod 644 "$REPORTS/$1.next"
    mv -f "$REPORTS/$1.next" "$REPORTS/$1"
}

# A grant is letters and digits.
is_grant() {
    case $1 in '' | *[!0-9A-Za-z]*) return 1 ;; esac
}

# An earlier release kept the list of folders and their compose file in project-exports, which the journal writes.
# Compose stops reading that file, and each folder of the list waits until the owner says yes to it again.
set_earlier_folders_aside() {
    [ ! -e "$STATE/earlier-read" ] || return 0
    prepare_folder_state
    remove_compose_file project-exports/compose.folders.yaml
    if [ -e project-exports/bound.list ] && mv -f -- project-exports/bound.list "$STATE/earlier.list"; then
        read_earlier_folders
    fi
    publish_unconfirmed
    : > "$STATE/earlier-read"
}

read_earlier_folders() {
    local line grant rest path
    [ -f "$STATE/earlier.list" ] && [ ! -L "$STATE/earlier.list" ] || return 0
    head -c 65536 "$STATE/earlier.list" | while IFS= read -r line; do
        grant=${line%% *}
        rest=${line#* }
        path=${rest#* }
        is_grant "$grant" || continue
        case $path in /*) printf 'give %s %s\n' "$grant" "$path" > "$STATE/earlier/$grant" ;; esac
    done
}

# The grants whose folder waits for the owner's yes, one a line.
publish_unconfirmed() {
    local file
    for file in "$STATE"/earlier/*; do
        [ ! -f "$file" ] || printf '%s\n' "${file##*/}"
    done > "$STATE/unconfirmed"
    publish unconfirmed "$STATE/unconfirmed"
}