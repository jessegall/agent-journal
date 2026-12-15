# Stands in for a screen of the installer: the answer it gives when the user chooses the row of the key, with what the
# screen names for choosing it, so the script acts on it as it would on the real screen.
chosen_answer() {
    jq -c --arg key "$2" '{action: "choose", key: $key}
        + ([.sections[] | select(.type == "list") | .items[]? | select(.key == $key) | .onSelect | select(length > 0)
            | {on_select: .}] | first // {})' "$1"
}
