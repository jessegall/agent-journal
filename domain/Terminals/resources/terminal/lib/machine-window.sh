#!/bin/sh
# The window of a connected machine and its screens come with the worker, so a new worker brings a new window too.

# Puts them in the folder of the connection, once for each version of the worker. Each file is replaced whole, as a window
# that is open still reads the one before it.
place_machine_window() {
    local folder=$1 version=$2 items=@WINDOW_FILES@ entry
    [ "$(cat "$folder/menu/version" 2> /dev/null)" != "$version" ] || return 0
    printf '%s' "$items" | HOME=/dev/null jq -r 'keys[]' | while IFS= read -r entry; do
        case "$entry" in /* | *..* | *[!a-zA-Z0-9._/-]*) return 1 ;; esac
        mkdir -p "$folder/menu/$(dirname "$entry")" || return 1
        printf '%s' "$items" | HOME=/dev/null jq -erj --arg entry "$entry" '.[$entry]' > "$folder/menu/$entry.next" || return 1
        mv -f "$folder/menu/$entry.next" "$folder/menu/$entry" || return 1
    done || return 1
    printf '%s\n' @WINDOW@ > "$folder/connect-window.sh.next" || return 1
    mv -f "$folder/connect-window.sh.next" "$folder/connect-window.sh" || return 1
    printf '%s\n' "$version" > "$folder/menu/version"
}
