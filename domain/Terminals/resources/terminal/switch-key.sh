#!/bin/sh
# Chooses the key that switches between a running driver and its settings on the switch key screen: F1 to F12, or Off.
# Usage: switch-key.sh
set -u

JOURNAL_BUNDLE=${JOURNAL_BUNDLE:-$(dirname "$0")}
# shellcheck disable=SC1091
. "$JOURNAL_BUNDLE/lib/switch-key.sh"
# shellcheck disable=SC1091
. "$JOURNAL_BUNDLE/lib/texts.sh"
# shellcheck disable=SC1091
. "$JOURNAL_BUNDLE/lib/menu.sh"

main() {
    local values status=0
    keep_work_folder
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
    write_choices "$(switch_key)" "$(print_text switch.current)" > "$values" &&
        run_screen "$JOURNAL_BUNDLE/offline/switch-key.json" "$values" || status=$?
    return "$status"
}

# The screen's values: the current key chosen and named Current, every other one an option.
write_choices() {
    HOME=/dev/null jq -n --arg current "$1" --arg words "$2" \
        '[("F" + (range(1; 13) | tostring)), "off"] | map({("mark_" + .): (if . == $current then "chosen" else "option" end),
            ("current_" + .): (if . == $current then $words else "" end)}) | add'
}

# The key chosen on the screen is kept for this user, and shown once the screen is gone.
action_set_switch_key() {
    local name
    name=$(action_value "$1" key)
    save_key "$name" || return 1
    if [ "$name" = off ]; then
        printf '%s\n' "$(print_text switch.off)" > /dev/tty
    else
        printf '%s\n' "$(print_text switch.set key "$name")" > /dev/tty
    fi
    return 0
}

save_key() (
    umask 077
    mkdir -p "$(dirname "$(switch_key_file)")" && printf '%s\n' "$1" > "$(switch_key_file)"
)

main "$@"
