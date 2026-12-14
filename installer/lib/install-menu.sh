# Asks where the journal goes through the screens written ahead of time, and keeps the place, so running the line again
# goes on at the screen where it stopped with what was typed. Sourced by install.sh after the terminal's menu library.

# Prints the folder and the address chosen, as name=value lines; ends with 1 when the user quit, keeping what was typed.
install_menu_run() {
    local release=$1 folder=$2 address=$3 saved answer status=0
    saved=$(install_place_file)
    write_install_place "$release" "$saved" "$folder" "$address" null
    answer=$(screen_run "$release/installer/menus/install-location.json" "$saved" < /dev/tty 2> /dev/tty) || status=$?
    write_install_place "$release" "$saved" "$folder" "$address" "${answer:-null}"
    if [ "$status" -ne 0 ]; then
        printf 'Nothing was installed. What you typed is kept for the next time you run the line.\n' >&2
        return 1
    fi
    jq -r '"folder=" + (.folder | tojson), "address=" + (.address | tojson)' "$saved"
}

# The installer's place lies in the user's own state folder, outside every installation.
install_place_file() {
    local folder
    folder="${XDG_STATE_HOME:-$HOME/.local/state}/journal"
    mkdir -p "$folder" && chmod 700 "$folder"
    printf '%s\n' "$folder/install-place.json"
}

# The place is written whole: beside the saved one, then moved over it.
write_install_place() {
    local release=$1 saved=$2 before=null
    [ -s "$saved" ] && before=$(cat "$saved")
    jq -n --argjson saved "$before" --arg folder "$3" --arg address "$4" --argjson answer "$5" \
        -f "$release/installer/install-state.jq" > "$saved.new" && mv "$saved.new" "$saved"
}

# A finished installation forgets the place, so a later run starts at the first screen.
forget_install_place() {
    rm -f -- "$(install_place_file)"
}
