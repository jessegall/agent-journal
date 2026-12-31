# Stands in for signed-request.sh in a display test: a sign that shows a menu is answered with FIRST_ANSWER, and one that
# waits for its answer with LATER_ANSWER. What was sent stands in the file SIGNS.

send_signed_lines() {
    local headers='' lines name='' answer="$FIRST_ANSWER"
    while [ $# -gt 0 ]; do
        [ "$1" != --dump-header ] || headers=$2
        shift
    done
    lines=$(cat)
    printf '%s\n' "$lines" >> "$SIGNS"
    case "$lines" in
        *'data = "'*)
            name=${lines#*data = \"}
            name=$(printf '%s' "${name%% *}" | sha256_of)
            ;;
        *Journal-Menu-Waits:*)
            name=${lines#*Journal-Menu-Waits: }
            name=${name%%\"*}
            answer=$LATER_ANSWER
            ;;
    esac
    [ -z "$name" ] || [ -z "$headers" ] || printf 'Journal-Menu-Choice: %s %s\r\n' "$name" "$answer" > "$headers"
}
