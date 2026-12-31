# Stands in for the menu library of the machine script: it answers each screen at once, with what the screen proposes
# and the LOGIN of the test, and writes down in $SEEN what the screens showed. Nothing is drawn.

has_menu_terminal() { :; }
hold_menu() { :; }
release_menu() { :; }

keep_work_folder() {
    TMPDIR=$(mktemp -d "${TMPDIR:-/tmp}/journal-work.XXXXXXXX")
    export TMPDIR
}

remove_work_folder() { rm -rf -- "$TMPDIR"; }

# The progress screen: waits until the work says it ended.
run_screen() {
    while [ "$(jq -r '.finished' "$2")" != yes ]; do sleep 0.05; done
    jq -r 'select(.words != "") | .words' "$2" >> "$SEEN"
}

run_screen_alone() {
    case "${1##*/}" in
        machine-setup.json)
            jq -r '.line, (.places_error | select(. != ""))' "$2" >> "$SEEN"
            if [ -n "${REFUSED_ONCE:-}" ] && [ ! -e "$TMPDIR/refused" ]; then
                : > "$TMPDIR/refused"
                jq '{name, places: "0", memory, disk}' "$2" > "$2.typed"
            else
                jq '{name, places: (if .places == "0" then "3" else .places end), memory, disk}' "$2" > "$2.typed"
            fi
            ;;
        machine-choice.json)
            jq -r '.question' "$2" >> "$SEEN"
            jq --arg answer "$LOGIN" '.answer = $answer' "$2" > "$2.next" && mv "$2.next" "$2"
            ;;
        machine-stop.json) jq -r '.title, .hint' "$2" >> "$SEEN"; return 1 ;;
        machine-connected.json) jq -r '.line' "$2" >> "$SEEN" ;;
    esac
}
