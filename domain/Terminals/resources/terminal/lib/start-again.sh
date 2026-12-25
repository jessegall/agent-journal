# Starts a terminal again on the newer files, in the same chat. The journal gave this terminal a code for it that works
# once, so the owner is not asked again. Needs journal-updates.sh, continue-chat.sh and run-driver.sh.

# The most times the journal is asked to go on while it still counts the ended run.
RESTART_TRIES=8

# Runs the launcher of the newest client in place of this one, with the code in its surroundings and never among its
# words, which every program of this computer can read: start_again <chat folder>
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

# Goes on with the chat in the launcher that was started again; the journal is told when that fails, so the chat says why:
# go_on_after_restart <origin> <key> chat <chat>
go_on_after_restart() {
    local origin=$1 key=$2 chat=$4 code=$JOURNAL_RESTART_CODE chosen folder STARTS_AGAIN=yes
    unset JOURNAL_RESTART_CODE
    RESTART_TOKEN=$JOURNAL_TOKEN
    RESTART_FAILURE=unreached
    trap 'report_failed_restart "$JOURNAL_ORIGIN"; remove_work_folder' 0
    print_text launcher.starts_again >&2
    wait_for_journal "$origin"
    # The end of the run may not have reached a journal that was updating itself.
    end_run "$origin" "$RESTART_TOKEN" || :
    RESTART_FAILURE=refused
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
    chosen=$(take_up_chat "$origin" "$key" "$chat" "$code" "$folder") || stop_not_started_again "$chat"
    RESTART_FAILURE=unstarted
    RESTART_TOKEN=$(start_value "$chosen" token)
    start_driver "$origin" "$chosen" "$RESTART_TOKEN"
}

stop_not_started_again() {
    print_text launcher.not_started_again chat "$1" >&2
    exit 1
}

# Binds a new run to the chat with the code, and prints its values: take_up_chat <origin> <key> <chat> <code> <folder>
take_up_chat() {
    local origin=$1 key=$2 chat=$3 folder=$5 tries=0 status
    printf '%s' "$4" > "$folder/code"
    while :; do
        status=$(send_signed "$key" --max-time 20 --max-filesize 65536 --header 'Accept: application/json' \
            --data-urlencode "machine=$(hostname)" --data-urlencode "restart@$folder/code" \
            --output "$folder/continue.json" --write-out '%{http_code}' "$origin/terminal/chats/$chat/continue") || status=000
        [ "$status" != 200 ] || break
        tries=$((tries + 1))
        case "$status" in 000 | 409 | 429 | 5??) [ "$tries" -lt "$RESTART_TRIES" ] || return 1 ;; *) return 1 ;; esac
        sleep 2
    done
    make_secret > "$folder/token"
    printf '{}\n' > "$folder/waiting.json"
    poll_reconnect "$origin" "$key" "$chat" "$folder"
    [ "$(jq -r '.ended' "$folder/waiting.json")" = 0 ] && print_continued_values "$folder"
}

report_failed_restart() {
    end_run "$1" "$RESTART_TOKEN" --data-urlencode "restart=$RESTART_FAILURE" || :
}

# Ends the run of the token: end_run <origin> <token> [curl arguments...]
end_run() {
    local origin=$1 token=$2
    shift 2
    send_signed "$token" --fail --max-time 10 --request POST "$@" --output /dev/null "$origin/terminal/sessions/end"
}
