# The command a driver's settings run for a script of the journal, sourced by the scripts of each driver.

# Names the script through run-newest.sh, so a running terminal takes its later versions; a client that does not lie
# beside that file names its own script.
print_script_command() {
    local newest="${JOURNAL_BUNDLE%/*}/run-newest.sh"
    if [ -f "$newest" ]; then
        quote_argument "$newest" && printf ' %s' "$1"
    else
        quote_argument "$JOURNAL_BUNDLE/$1"
    fi
}

quote_argument() {
    printf "'%s'" "$(printf '%s' "$1" | sed "s/'/'\\\\''/g")"
}
