# Starts the program of a terminal again in the same window and the same chat, on the account chosen for its agent. The
# journal gave this terminal a code for it that works once, so the owner is not asked again. Nothing else does this: newer
# files go into a terminal that runs. Needs journal-updates.sh, client-update.sh, continue-chat.sh and run-driver.sh.

# The most times the journal is asked to go on while it still counts the ended run.
RESTART_TRIES=8

# Runs the launcher of the newest client in place of this one, with the code in its surroundings and never among its
# words, which every program of this machine can read: start_again <chat folder>
start_again() {
    local answer newest
    read -r answer < "$1/restart"
    rm -f -- "$1/restart"
    newest=$(print_newest_client "$(head -n 1 "$JOURNAL_ORIGIN_FILE")" "$JOURNAL_BUNDLE") || newest=$JOURNAL_BUNDLE
    [ -f "$newest/launcher.sh" ] || newest=$JOURNAL_BUNDLE
    JOURNAL_RESTART_CODE=${answer#*:}
    export JOURNAL_RESTART_CODE
    trap - INT HUP TERM
    run_client "$newest" chat "${answer%%:*}"
}

# Goes on with the chat in the launcher that was started again: go_on_after_restart <origin> <key> chat <chat>
go_on_after_restart() {
    local origin=$1 key=$2 chat=$4 code=$JOURNAL_RESTART_CODE chosen folder
    unset JOURNAL_RESTART_CODE
    STARTS_AGAIN=yes
    print_text launcher.starts_again >&2
    wait_for_journal "$origin"
    # The end of the run may not have reached a journal that was away.
    send_signed "$JOURNAL_TOKEN" --fail --max-time 10 --request POST --output /dev/null "$origin/terminal/sessions/end" || :
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
    chosen=$(take_up_chat "$origin" "$key" "$chat" "$code" "$folder") || chosen=
    rm -rf -- "$folder"
    # Without the code the owner is asked, as for any terminal.
    [ -n "$chosen" ] || continue_named_chat "$origin" "$key" "$chat"
    start_driver "$origin" "$chosen" "$(start_value "$chosen" token)"
}

# Binds a new run to the chat with the code, and prints its values: take_up_chat <origin> <key> <chat> <code> <folder>
take_up_chat() {
    local origin=$1 key=$2 chat=$3 folder=$5 tries=0 status
    (umask 077 && printf '%s' "$4" > "$folder/code")
    while :; do
        status=$(send_signed "$key" --max-time 20 --max-filesize 65536 --header 'Accept: application/json' \
            --data-urlencode "machine=$(hostname)" --data-urlencode "restart@$folder/code" \
            --output "$folder/continue.json" --write-out '%{http_code}' "$origin/terminal/chats/$chat/continue") || status=000
        [ "$status" != 200 ] || break
        tries=$((tries + 1))
        case "$status" in 000 | 409 | 429 | 5??) [ "$tries" -lt "$RESTART_TRIES" ] || return 1 ;; *) return 1 ;; esac
        sleep 2
    done
    [ "$(HOME=/dev/null jq -r '.allowed' "$folder/continue.json")" = true ] || return 1
    make_secret > "$folder/token"
    printf '{}\n' > "$folder/waiting.json"
    poll_reconnect "$origin" "$key" "$chat" "$folder"
    [ "$(HOME=/dev/null jq -r '.ended' "$folder/waiting.json")" = 0 ] && print_continued_values "$folder"
}

# Reports to the journal why the program did not start on the chosen account, which puts the agent back on the one it had and
# gives a code to start again with; fails without one: return_to_account <chat folder> <why>
return_to_account() {
    local headers="$1/end.headers" name value
    send_signed "$JOURNAL_TOKEN" --fail --max-time 20 --retry 5 --retry-delay 2 --retry-connrefused \
        --data-urlencode "failure=$2" --dump-header "$headers" --output /dev/null \
        "$(head -n 1 "$JOURNAL_ORIGIN_FILE")/terminal/sessions/end" || return 1
    while IFS=': ' read -r name value; do
        case "$name" in
            [Jj]ournal-[Cc]hange-[Aa]ccount) (umask 077 && printf '%s\n' "${value%"$(printf '\r')"}" > "$1/restart") ;;
        esac
    done < "$headers"
    rm -f -- "$headers"
    [ -s "$1/restart" ]
}

# Why the program does not work on the chosen account; fails for one that does, or that started on no other account:
# print_start_failure <chat folder> <exit status>
print_start_failure() {
    if [ -e "$1/login-refused" ]; then
        print_text launcher.account_refused
        return 0
    fi
    [ "${STARTS_AGAIN:-}" = yes ] && [ "$2" -ne 0 ] && [ ! -e "$1/started" ] || return 1
    print_text launcher.account_unstarted
}
