# The texts a person reads, which the journal writes into texts.tsv beside the screens: the file JOURNAL_TEXTS names,
# else the one in JOURNAL_BUNDLE, else the installation's own when a script runs in its folder.

# The text of the key, with each :name mark named after it filled in with the value after the name; the key itself
# when the file has no such text.
text_of() {
    local key=$1 text
    shift
    text=$(awk -F '\t' -v key="$key" '$1 == key { print $2; exit }' "${JOURNAL_TEXTS:-${JOURNAL_BUNDLE:-resources/terminal}/texts.tsv}" 2> /dev/null)
    [ -n "$text" ] || text=$key
    while [ "$#" -ge 2 ]; do
        text=$(filled_mark "$text" "$1" "$2")
        shift 2
    done
    printf '%s\n' "$text"
}

# The text with every :name mark of the name replaced by the value.
filled_mark() {
    awk -v text="$1" -v mark=":$2" -v value="$3" 'BEGIN {
        while ((place = index(text, mark)) > 0) {
            text = substr(text, 1, place - 1) value substr(text, place + length(mark))
        }
        print text
    }'
}
