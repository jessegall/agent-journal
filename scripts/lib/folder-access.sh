#!/bin/sh
# Shared by the folder access script and the installer: which folders the agents' Docker may be given, and how a folder is
# known again after it was given.
#   . scripts/lib/folder-access.sh

# Fails with why for a folder the agents' Docker must never be given: one that is no real folder, the home folder or one above
# it, the installation's own folder or one inside it, or a system folder (JOURNAL_SYSTEM_FOLDERS names them in a test).
require_shareable_folder() {
    local folder=$1 installation=$2 protected
    case "$folder" in
        /?*) ;;
        *) echo "it is not written as a full path" && return 1 ;;
    esac
    [ "$(printf '%s' "$folder" | LC_ALL=C tr -d '[:cntrl:]"\\')" = "$folder" ] || { echo "its name holds characters the journal does not take" && return 1; }
    [ ! -L "$folder" ] || { echo "it is a link to another place" && return 1; }
    [ -d "$folder" ] || { echo "there is no such folder" && return 1; }
    case "$HOME/" in "$folder"/*) echo "it holds the home folder" && return 1 ;; esac
    for protected in "$installation" ${JOURNAL_SYSTEM_FOLDERS:-/etc /var /run /tmp /usr /bin /sbin /System /Library /private /Applications}; do
        if overlap_folders "$folder" "$protected"; then
            echo "it is or holds $protected" && return 1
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
