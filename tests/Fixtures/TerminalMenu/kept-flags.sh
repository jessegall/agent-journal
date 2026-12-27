#!/bin/sh
# Starts the driver of one chat a few times after each other through the launcher, with mocks of the drivers and of the
# journal's answers. RUNS is a JSON list of the starts: way (new and screen for a choice on the start screen, chat for
# journal chat <id>, latest for --continue and restart for a terminal that starts again after an update), driver, and
# words, those typed behind the command. Each start writes the words its driver got to words-<n>.json, what the user
# read to stderr-<n>, and "yes" to starts-again-<n> when the terminal may start again after an update; every request to
# the journal is written to requests.
set -u

load_launcher() {
    local bundle=$HOME/bundle driver
    mkdir -p "$bundle" "$HOME/project" "$HOME/server" "$HOME/tools"
    # shellcheck disable=SC1091
    . "$RELEASE/installer/lib/client.sh"
    copy_client_files "$RELEASE" "$bundle"
    for driver in claude codex; do
        cat > "$HOME/tools/$driver" << 'DRIVER'
#!/bin/sh
jq -nc '$ARGS.positional' --args -- "$@" > "$HOME/words-$RUN.json"
DRIVER
        chmod +x "$HOME/tools/$driver"
    done
    PATH="$HOME/tools:$PATH"
    JOURNAL_BUNDLE=$bundle
    JOURNAL_SERVER_FOLDER=$HOME/server
    JOURNAL_PROJECT_ROOT=$HOME/project
    export PATH JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT RUN
    printf 'http://127.0.0.1:1\n' > "$JOURNAL_SERVER_FOLDER/origin"
    printf 'key\n' > "$JOURNAL_SERVER_FOLDER/key"
    # The launcher without its last line, which would start it.
    sed '$d' "$bundle/launcher.sh" > "$HOME/launcher-functions.sh"
    # shellcheck disable=SC1091
    . "$HOME/launcher-functions.sh"
    cd "$HOME/project" || exit 1
}

# What the journal answers for the chat: the driver of this start, and the start before it as its last run.
print_values() {
    jq -nc --arg driver "$DRIVER" --arg run "$RUN" --arg previous "$PREVIOUS" '{driver: $driver, driverLabel: $driver,
        session: "run\($run)", previousRun: $previous, model: "sonnet", effort: "high", token: "token"}'
}

mock_journal() {
    send_signed() { printf '%s\n' "$*" >> "$HOME/requests"; }
    wait_for_journal() { :; }
    renew_client() { :; }
    has_menu_terminal() { return 0; }
    run_held_menu() { print_values; }
    run_shown() { "$@"; }
    print_old_link_notice() { :; }
    refuse_shared_connection() { :; }
    offer_leftover_logins_removal() { :; }
    fetch_screen() { printf '{"sections":[{"type":"list","items":[{"key":"01chat"}]}]}\n' > "$4"; }
    go_on_with_chat() { print_values; }
    take_up_chat() { print_values; }
}

start_one_way() {
    local way=$1
    shift
    case "$way" in
        chat) main chat 01chat "$@" ;;
        latest) main --continue "$@" ;;
        restart) JOURNAL_RESTART_CODE=code JOURNAL_TOKEN=token JOURNAL_ORIGIN=http://127.0.0.1:1 main chat 01chat ;;
        *) main "$@" ;;
    esac
}

start_each() {
    local count start words
    count=$(printf '%s\n' "$RUNS" | jq length)
    RUN=0
    PREVIOUS=
    while [ "$RUN" -lt "$count" ]; do
        start=$(printf '%s\n' "$RUNS" | jq -c --argjson run "$RUN" '.[$run]')
        DRIVER=$(printf '%s\n' "$start" | jq -r .driver)
        words=$(printf '%s\n' "$start" | jq -r '.words | @sh')
        eval "set -- $words"
        (start_one_way "$(printf '%s\n' "$start" | jq -r .way)" "$@") 2> "$HOME/stderr-$RUN"
        [ ! -f "$JOURNAL_SERVER_FOLDER/chats/run$RUN/started-with" ] || printf 'yes\n' > "$HOME/starts-again-$RUN"
        PREVIOUS=run$RUN
        RUN=$((RUN + 1))
    done
}

load_launcher
mock_journal
start_each
