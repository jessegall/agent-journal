# What is chosen on the screens of the installer, kept in one file until the install is over.
# Sourced by install.sh through libraries.sh.

# The value of that name among the name=value lines of the chosen place.
read_location_value() {
    printf '%s\n' "$1" | sed -n "s/^$2=//p" | HOME=/dev/null jq -r .
}

# The installer's place lies in the user's own state folder, outside every installation.
print_location_file() {
    local folder
    folder="${XDG_STATE_HOME:-$HOME/.local/state}/journal"
    mkdir -p "$folder" && chmod 700 "$folder"
    printf '%s\n' "$folder/install-place.json"
}

# The place is written whole: beside the saved one, then moved over it.
write_install_location() {
    local release=$1 saved=$2 before=null
    [ -s "$saved" ] && before=$(cat "$saved")
    HOME=/dev/null jq -n --argjson saved "$before" --arg folder "$3" --arg address "$4" --arg name "$(propose_name)" --argjson answer "$5" \
        -f "$release/installer/install-state.jq" > "$saved.new" && mv "$saved.new" "$saved"
}

# Writes the note the location screen shows for the way users reach the journal: where to point a proxy, or where to
# point the domain the journal serves, the address as the screen's field holds it; none for the server's own address.
write_reach_note() {
    local reach domain note
    reach=$(HOME=/dev/null jq -r '.reach // "address"' "$1")
    domain=$(HOME=/dev/null jq -r '.domain // ""' "$1")
    case "$reach" in
        proxy) note=$(print_text menu.reach_note_proxy domain "$domain") ;;
        served) note=$(print_text menu.reach_note_served domain "$domain") ;;
        *) note= ;;
    esac
    HOME=/dev/null jq --arg note "$note" '. + {reach_note: (if $note == "" then [] else [$note] end)}' "$1" > "$1.new" && mv "$1.new" "$1"
}

# A finished installation forgets the place, so a later run starts at the first screen.
clear_install_location() {
    rm -f -- "$(print_location_file)"
}
