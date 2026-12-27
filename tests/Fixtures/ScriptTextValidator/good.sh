#!/bin/sh
# A script that looks each text up by its key: "a quoted sentence in a comment is no text".

main() {
    printf '%s\n' "$(print_text install.stopped folder "$HOME/agent-journal")"
    jq -c 'if $model == "" then . else .model = $model end' "$1"
    printf 'step %s of %s\n' "$2" "$3"
    ask_postgres "$user" "DROP DATABASE IF EXISTS \"${database}_failed\""
    ask_postgres "$user" "SELECT name FROM lamps WHERE lit"
    # A text before the journal's files are on this machine, so no texts file can hold it.
    printf '%s\n' 'curl is needed to install the journal: install it first.'
    # A line in the log of the container, which has no texts file.
    echo 'The lamp waits for its light' >&2
    ask_postgres "$user" "DO \$\$ BEGIN CREATE ROLE \"$2_lamps\"; EXCEPTION WHEN duplicate_object THEN NULL; END \$\$"
}

main "$@"
