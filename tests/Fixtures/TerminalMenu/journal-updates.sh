#!/bin/sh
# Fetches the client files of a journal as a terminal does, with a mock curl that notes its calls and gives the answer in
# the home folder. STEP names what happens, ORIGIN the address, DIGEST the one the journal names.
set -u

JOURNAL_BUNDLE=$HOME/installed
. "$RELEASE/domain/Terminals/resources/terminal/lib/digest.sh"
. "$RELEASE/resources/terminal/lib/signed-request.sh"
. "$RELEASE/domain/Terminals/resources/terminal/lib/journal-updates.sh"

mock_curl() {
    rm -f "$HOME/bin/curl"
    cat > "$HOME/bin/curl" <<'CURL'
#!/bin/sh
cat > /dev/null
printf '%s\n' "$*" >> "$HOME/curl-calls"
[ -f "$HOME/answer.json" ] || exit 7
while [ "$#" -gt 0 ]; do
    [ "$1" != --output ] || cat "$HOME/answer.json" > "$2"
    shift
done
sleep 0.2
CURL
    chmod +x "$HOME/bin/curl"
}

fetch() {
    fetch_client "$ORIGIN" a-key "$ORIGIN/client-files" "$DIGEST" "$JOURNAL_BUNDLE"
}

chosen() {
    keep_always "$ORIGIN"
    fetch
}

# Ten terminals that see the newer files at the same moment.
together() {
    local count=0
    keep_always "$ORIGIN"
    while [ "$count" -lt 10 ]; do
        fetch &
        count=$((count + 1))
    done
    wait
}

not_chosen() {
    ! fetch
}

# The yes was for the address before this one.
other_address() {
    keep_always https://elsewhere.example
    ! fetch
}

taken_back() {
    keep_always "$ORIGIN"
    forget_always "$ORIGIN"
    ! fetch
}

# Its user said Update to these files once; the setting stays as it was.
once() {
    UPDATE_YES=$DIGEST fetch
    ! updates_by_itself "$ORIGIN"
}

# The yes was for the files before these.
once_for_others() {
    ! UPDATE_YES=$(name_of a) fetch
}

# The yes is for a digest the journal's files do not have.
once_refused() {
    ! UPDATE_YES=$DIGEST fetch && print_update_failure "$ORIGIN" > "$HOME/failure"
}

# The second try falls within the minutes after a failure.
refused() {
    keep_always "$ORIGIN"
    ! fetch && ! fetch && print_update_failure "$ORIGIN" > "$HOME/failure"
}

# The files came, and then one of them changed there, one is gone and one is new. Prints their digest after the next try,
# and what a program that runs from the changed file still reads of it.
changed_since() {
    local client
    chosen
    client=$(print_updates_folder "$ORIGIN")/$DIGEST
    printf 'changed by hand\n' > "$client/wait-for-work.sh"
    rm "$client/lib/digest.sh"
    : > "$client/lib/of-nobody.sh"
    exec 9< "$client/wait-for-work.sh"
    fetch
    print_client_digest "$client" > "$HOME/digest-after"
    cat <&9 > "$HOME/still-read"
}

# Three versions one after the other, of which a program still names the first.
older_ones() {
    local folder
    keep_always "$ORIGIN"
    folder=$(print_updates_folder "$ORIGIN")
    for name in a b c; do
        mkdir -p "$folder/$(name_of "$name")"
        cp "$RELEASE/domain/Terminals/resources/terminal/run-newest.sh" "$folder/$(name_of "$name")/"
        use_client "$folder" "$(name_of "$name")"
    done
    mkdir "$folder/$(name_of d)"
    # A name of its own: the function that asks has a folder too, which only some shells pass on as it was.
    NAMED_CLIENT=$folder/$(name_of a)
    ps() { printf '%s\n' "sh $JOURNAL_BUNDLE/wait-for-work.sh" "sh $NAMED_CLIENT/wait-for-work.sh"; }
    remove_old_clients "$folder"
}

# Two versions were fetched before the yes is taken back; prints what a terminal on the first goes on with, then and
# once the user says yes again.
taken_back_after_fetch() {
    local folder
    keep_always "$ORIGIN"
    folder=$(print_updates_folder "$ORIGIN")
    for name in a b; do
        mkdir -p "$folder/$(name_of "$name")"
        cp "$RELEASE/domain/Terminals/resources/terminal/run-newest.sh" "$folder/$(name_of "$name")/"
        use_client "$folder" "$(name_of "$name")"
    done
    forget_always "$ORIGIN"
    print_newest_client "$ORIGIN" "$folder/$(name_of a)" >&2
    keep_always "$ORIGIN"
    print_newest_client "$ORIGIN" "$folder/$(name_of a)" >&2
}

name_of() {
    printf "%064d" 0 | tr 0 "$1"
}

mkdir -p "$JOURNAL_BUNDLE"
printf 'https://example.test/journal\n' > "$JOURNAL_BUNDLE/repository"
mock_curl
"$STEP"
