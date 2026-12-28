#!/bin/sh
# Loads the launcher's functions with the screen drawing and the journal's answers replaced by small mocks, runs the
# part of the start screen that STEP names, and writes what happened to files in the home folder: stale_refresh (a read
# overtaken by a choice), esc (the person leaves), refused (a start the journal refuses once), unreachable (a start
# the journal cannot be reached for), reachable (a journal that answers lets the start go on quietly), unreached_plain
# (a journal that cannot be reached, without a person at the terminal, names the address and why) named_chat (the
# chat named on the command line goes on with the session of its last run), chosen_sessions (what a session chosen
# under S goes on in: its chat, or a new one when it never had a chat or that chat is gone), unreached_transfer (a
# transfer of files the journal cannot be reached for, first with Try again and then left) and lost_answer (a start
# whose first answer gets lost).
set -u

SCREEN_JSON='{"key":"start","title":"Start","refreshAddress":"/terminal/menus/v1/start","sections":[],"values":{"model":"old","revision":"first"}}'
REFUSED_JSON='{"key":"start","title":"Start","refreshAddress":"/terminal/menus/v1/start","sections":[{"type":"field","field":{"name":"name","label":"Name","value":""}}],"values":{"model":"new","revision":"second"}}'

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

# The first read gives the old screen after a choice put a new one in its place; the second ends the loop.
stale_refresh() {
    local folder=$HOME/start
    mkdir -p "$folder"
    printf '%s\n' "$SCREEN_JSON" > "$folder/screen.json"
    cp "$folder/screen.json" "$folder/good.json"
    printf '{"read":0}\n' > "$folder/values.json"
    FETCHES=0
    fetch_screen() {
        FETCHES=$((FETCHES + 1))
        if [ "$FETCHES" -eq 1 ]; then
            printf '%s\n' "$SCREEN_JSON" > "$4"
            printf '%s\n' "$REFUSED_JSON" > "$folder/choice.json"
            replace_screen "$folder/choice.json" "$folder/screen.json"
            return 0
        fi
        return 2
    }
    wait_or_retry() { :; }
    refresh_screen origin key "$folder"
    jq -r '.values.model' "$folder/screen.json" > "$HOME/model"
}

# Runs both screen requests through the menu action, with the two replies placed at their requested targets.
screen_actions() {
    local fetch_status=0 post_status=0 values=$HOME/values.json
    JOURNAL_ORIGIN=http://127.0.0.1:1
    JOURNAL_SCREEN_KEY=key
    MENU_OPEN=$HOME/open/screen.json
    MENU_FIRST=$HOME/first/screen.json
    mkdir -p "$HOME/open" "$HOME/first"

    fetch_screen() {
        [ "$3" = /menu ] && printf '%s\n' "$SCREEN_JSON" > "$4"
    }

    post_choice() {
        [ "$3" = /choose ] && [ "$6" = "$MENU_OPEN" ] && jq -e '.name == "typed name"' "$8" > /dev/null &&
            printf '%s\n' "$REFUSED_JSON" > "$7"
    }

    act_on '{"on_select":{"type":"fetch_menu","values":{"address":"/menu","target":"open"}}}' "$values" ||
        fetch_status=$?
    act_on '{"values":{"name":"typed name"},"on_select":{"type":"post_choice","values":{"address":"/choose","target":"first"}}}' \
        "$values" || post_status=$?
    printf '%s\n' "$fetch_status" "$post_status" > "$HOME/status"
    jq -r '.values.revision' "$MENU_OPEN" "$MENU_FIRST" > "$HOME/revisions"
}

mock_screens() {
    PRESSES=0
    POSTS=0
    has_menu_terminal() { return 0; }
    refresh_screen() { :; }
    fetch_screen() { printf '%s\n' "$SCREEN_JSON" > "$4"; }
}

unreached_transfer() {
    fetch_screen() { return 1; }
    run_screen() {
        basename "$1" .json >> "$HOME/screens"
        [ "$(wc -l < "$HOME/screens")" -lt 2 ]
    }
    show_transfer http://127.0.0.1:1 key receive 01 "$HOME" 2> "$HOME/stderr"
    printf '%s\n' "$?" > "$HOME/status"
}

esc() {
    mock_screens
    run_screen() { return 1; }
    show_start_screen http://127.0.0.1:1 key /terminal/menus/v1/start > "$HOME/stdout" 2> "$HOME/stderr"
    printf '%s\n' "$?" > "$HOME/status"
}

refused() {
    mock_screens
    run_screen() {
        PRESSES=$((PRESSES + 1))
        jq -r '.values.revision' "$1" >> "$HOME/shown-revisions"
        printf '{"revision":"saw-%s"}\n' "$PRESSES" > "$2.seen"
        printf '{"name":"typed name"}\n' > "$2.typed"
        return 0
    }
    post_choice() {
        POSTS=$((POSTS + 1))
        jq -r '.values.revision' "$6" >> "$HOME/posted-revisions"
        if [ "$POSTS" -eq 1 ]; then
            printf '%s\n' "$REFUSED_JSON" > "$7"
            return 7
        fi
        printf '{"action":"start","values":{"model":"new"}}\n' > "$7"
    }
    show_start_screen http://127.0.0.1:1 key /terminal/menus/v1/start > "$HOME/stdout" 2> "$HOME/stderr"
    printf '%s\n' "$?" > "$HOME/status"
    printf '%s\n' "$POSTS" > "$HOME/posts"
}

unreachable() {
    mock_screens
    run_screen() {
        PRESSES=$((PRESSES + 1))
        [ "$PRESSES" -gt 1 ] || return 0
        jq -r '.key' "$1" > "$HOME/second-screen"
        jq -r '.title' "$1" > "$HOME/second-title"
        return 1
    }
    printf 'APP_NAME="Team Journal"\n' > "$JOURNAL_SERVER_FOLDER/.env"
    post_choice() {
        POSTS=$((POSTS + 1))
        return 1
    }
    show_start_screen http://127.0.0.1:1 key /terminal/menus/v1/start > "$HOME/stdout" 2> "$HOME/stderr"
    printf '%s\n' "$?" > "$HOME/status"
    printf '%s\n' "$POSTS" > "$HOME/posts"
}

reachable() {
    curl() {
        return 0
    }
    (wait_for_journal https://journal.test --continue) > "$HOME/stdout" 2> "$HOME/stderr"
    printf '%s\n' "$?" > "$HOME/status"
}

unreached_plain() {
    has_menu_terminal() {
        return 1
    }
    (wait_for_journal http://127.0.0.1:1) > "$HOME/stdout" 2> "$HOME/stderr"
    printf '%s\n' "$?" > "$HOME/status"
}

named_chat() {
    local sessions
    printf 'http://127.0.0.1:1\n' > "$JOURNAL_SERVER_FOLDER/origin"
    printf 'key\n' > "$JOURNAL_SERVER_FOLDER/key"
    load_driver claude || exit 1
    sessions=$(print_sessions_folder "$JOURNAL_SERVER_FOLDER/chats/lastrun" "$JOURNAL_PROJECT_ROOT")
    mkdir -p "$sessions"
    printf '{"type":"user"}\n' > "$sessions/lastsession.jsonl"
    printf '%s\n' '{"theme":"light","verbose":true,"disableAllHooks":true,"apiKeyHelper":"other-program","hooks":{},
        "modelSettings":{"opus":{"autoCompactWindow":600000}}}' > "$JOURNAL_SERVER_FOLDER/chats/lastrun/settings.json"
    wait_for_journal() { :; }
    renew_client() { :; }
    go_on_with_chat() {
        printf '%s\n' "$3" > "$HOME/continued-chat"
        printf '{"session":"newrun","driver":"claude","previousRun":"lastrun"}\n'
    }
    run_driver() {
        cp "$2/resumed" "$2/settings.json" "$HOME"
        cp "$(print_sessions_folder "$2" "$JOURNAL_PROJECT_ROOT")/lastsession.jsonl" "$HOME/session.jsonl"
        exit 0
    }
    (main chat 01chat) > "$HOME/stdout" 2> "$HOME/stderr"
    printf '%s\n' "$?" > "$HOME/status"
}

# Each session chosen writes what is carried on: the chat of its run, or the session itself in a new chat.
chosen_sessions() {
    local session folder
    START_FOLDER=$HOME/start
    JOURNAL_ORIGIN=http://127.0.0.1:1
    JOURNAL_SCREEN_KEY=key
    choose_driver_session() { printf '%s\n' "$session"; }
    go_on_with_chat() {
        case "$3" in
            run-gone) return 4 ;;
            run-open) return 1 ;;
        esac
        printf 'chat of %s\n' "$3"
    }
    for session in ran gone open plain; do
        rm -rf "$START_FOLDER" && mkdir -p "$START_FOLDER"
        printf '{"values":{"driver":"claude"}}\n' > "$START_FOLDER/screen.json"
        folder=$JOURNAL_SERVER_FOLDER/chats/run-$session/projects/$(printf '%s' "$JOURNAL_PROJECT_ROOT" | tr -c '0-9A-Za-z' '-')
        [ "$session" = plain ] || { mkdir -p "$folder" && printf '{"type":"user"}\n' > "$folder/$session.jsonl"; }
        (action_resume_session) 2> /dev/null
        printf '%s: %s continued=%s resumed=%s\n' "$session" "$?" "$(cat "$START_FOLDER/continued" 2> /dev/null)" \
            "$(cat "$START_FOLDER/resumed" 2> /dev/null)" >> "$HOME/chosen"
    done
}

# The first registration reaches the journal and its answer is lost; the next one, of the same start, is answered.
lost_answer() {
    has_menu_terminal() { return 0; }
    run_held_menu() { printf '{}\n'; }
    build_chat_values() { printf '{}\n'; }
    start_address_again() { :; }
    open_new_chat() { :; }
    register_chat() {
        printf '%s %s\n' "$4" "$3" >> "$HOME/registered"
        [ "$(wc -l < "$HOME/registered")" -gt 1 ] && printf '{"session":"run"}\n'
    }
    start_driver() {
        printf '%s\n' "$3" > "$HOME/driver-token"
    }
    register_and_start http://127.0.0.1:1 key '{}'
}

load_launcher
"$STEP"
