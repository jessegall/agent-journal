# The texts a person reads, which the journal writes into texts.tsv beside the screens: the file JOURNAL_TEXTS names,
# else the one in JOURNAL_BUNDLE, else the installation's own when a script runs in its folder.

# The text of the key, with each :name mark named after it filled in with the value after the name; the key itself
# when the file has no such text.
text_of() {
    local key=$1 text
    shift
    text=$(grep -F -- "$key	" "${JOURNAL_TEXTS:-${JOURNAL_BUNDLE:-resources/terminal}/texts.tsv}" 2> /dev/null |
        text_in_lines "$key")
    [ -n "$text" ] || text=$key
    while [ "$#" -ge 2 ]; do
        text=$(filled_mark "$text" "$1" "$2")
        shift 2
    done
    printf '%s\n' "$text"
}

# The text the key names among the lines read from standard input, one "key<TAB>text" a line.
text_in_lines() {
    local name text
    while IFS='	' read -r name text || [ -n "$name" ]; do
        if [ "$name" = "$1" ]; then
            printf '%s\n' "$text"
            return
        fi
    done
}

# The text with every :name mark of the name replaced by the value.
filled_mark() {
    local text=$1 mark=":$2" filled=
    while :; do
        case $text in
            *"$mark"*)
                filled=$filled${text%%"$mark"*}$3
                text=${text#*"$mark"}
                ;;
            *) break ;;
        esac
    done
    printf '%s\n' "$filled$text"
}
