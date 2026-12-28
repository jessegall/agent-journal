#!/bin/sh
# Registers a chat with the real launcher and a journal of its own that writes down each registration, for the STEP that
# names what goes wrong: lost (the answer to the first one gets lost), changed (the same, and the person chooses another
# model before the next try, which that journal answers with a conflict).
set -u

load_launcher() {
    local bundle=$HOME/bundle
    mkdir -p "$bundle" "$HOME/project" "$HOME/server"
    # shellcheck disable=SC1091
    . "$RELEASE/installer/lib/client.sh"
    copy_client_files "$RELEASE" "$bundle"
    JOURNAL_BUNDLE=$bundle
    JOURNAL_SERVER_FOLDER=$HOME/server
    JOURNAL_PROJECT_ROOT=$HOME/project
    export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT
    # The launcher without its last line, which would start it.
    sed '$d' "$bundle/launcher.sh" > "$HOME/launcher-functions.sh"
    # shellcheck disable=SC1091
    . "$HOME/launcher-functions.sh"
    cd "$HOME/project" || exit 1
}

# The value of a field among the words of a request: field_of <name> <words...>
field_of() {
    local name=$1 word
    shift
    for word in "$@"; do
        case "$word" in "$name="*) printf '%s\n' "${word#*=}" ;; esac
    done
}

# The journal: it keeps the first registration it gets, loses its own first answer, and knows a start code only with the
# values it came with.
answer_registration() {
    local start digest values known
    values=$(cat)
    start=$(field_of start "$@")
    digest=$(field_of token_digest "$@")
    printf '%s %s %s\n' "$start" "$digest" "$(field_of terminal "$@")" >> "$HOME/registrations"
    known=$HOME/known-$start
    if [ ! -f "$known" ]; then
        printf '%s %s\n' "$digest" "$values" > "$known"
        [ "$(wc -l < "$HOME/registrations")" -gt 1 ] || { printf '\n000'; return 28; }
    fi
    if [ "$(cat "$known")" != "$digest $values" ]; then
        printf '\n409'
        return 22
    fi
    printf '{"session":"run%s","driverLabel":"Codex","deliveryMethod":"queue","chatAddress":"/chats/1"}\n200' "$start"
}

main() {
    load_launcher
    send_signed_lines() { shift; answer_registration "$@"; }
    has_menu_terminal() { return 0; }
    start_address_again() { :; }
    show_start_screen() { :; }
    run_held_menu() {
        [ "$STEP" = changed ] && printf '%s\n' '{"command":"codex","model":"new"}' || printf '%s\n' '{"command":"codex","model":"old"}'
    }
    build_chat_values() { printf '%s\n' "$1"; }
    open_new_chat() { :; }
    start_driver() {
        start_value "$2" session > "$HOME/session"
        printf '%s' "$3" | sha256_of > "$HOME/token-digest"
    }
    register_and_start http://127.0.0.1:1 key '{"command":"codex","model":"old"}'
}

main
