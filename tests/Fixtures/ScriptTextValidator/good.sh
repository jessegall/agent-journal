#!/bin/sh
# A script that looks each text up by its key: "a quoted sentence in a comment is no text".

main() {
    printf '%s\n' "$(text_of install.stopped folder "$HOME/agent-journal")"
    jq -c 'if $model == "" then . else .model = $model end' "$1"
    printf 'step %s of %s\n' "$2" "$3"
}

main "$@"
