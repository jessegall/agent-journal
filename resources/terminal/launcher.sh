#!/bin/sh
# Runs journal claude in a folder linked to a journal: it registers a new chat, writes its settings and runs the
# program with the journal's hooks and tools. The stub passes JOURNAL_ORIGIN_FOLDER, JOURNAL_LINK_FOLDER, JOURNAL_BUNDLE.
set -u

main() {
    local origin key program token session config
    origin=$(cat "$JOURNAL_ORIGIN_FOLDER/origin")
    key=$(cat "$JOURNAL_LINK_FOLDER/key")
    program=$(choose_program "${1:-}")
    [ "$#" -eq 0 ] || shift
    token=$(make_secret)
    session=$(register_chat "$origin" "$key" "$program" "$token") || stop_unregistered
    config=$(write_chat_config "$origin" "$session" "$program")
    run_program "$program" "$config" "$token" "$@"
}

# The first release starts Claude Code chats; the boot menu and Codex come with the next.
choose_program() {
    case "$1" in
        claude) printf 'claude\n' ;;
        *)
            printf 'journal: start a chat here with: journal claude\n' >&2
            exit 2
            ;;
    esac
}

make_secret() {
    od -An -N32 -tx1 /dev/urandom | tr -d ' \n'
}

sha256_of() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
}

# The folder key reaches curl on its standard input and the journal keeps only the token's digest.
register_chat() {
    local digest name terminal reply
    digest=$(printf '%s' "$4" | sha256_of)
    name="$(basename "$PWD") $(date '+%d %b %H:%M')"
    terminal="tty-$(make_secret | cut -c1-8)"
    reply=$(printf 'header = "Authorization: Bearer %s"\n' "$2" | curl -q --config - --silent --fail --max-time 20 \
        --data-urlencode "command=$3" --data-urlencode "name=$name" --data-urlencode "terminal=$terminal" \
        --data-urlencode "token_digest=$digest" --data-urlencode 'model=sonnet' --data-urlencode 'effort=medium' \
        --header 'Accept: application/json' "$1/terminal/sessions") || return 1
    printf '%s' "$reply" | sed -n 's/.*"session":"\([0-9a-z]*\)".*/\1/p'
}

stop_unregistered() {
    printf 'journal: the journal did not register this chat; nothing was started.\n' >&2
    exit 1
}

# Each chat keeps its own program folder, with the journal's hooks and tools written from the bundle's templates.
write_chat_config() {
    local config
    config="$JOURNAL_ORIGIN_FOLDER/agents/$2/$3"
    mkdir -p "$config"
    sed "s#__BUNDLE__#$JOURNAL_BUNDLE#g" "$JOURNAL_BUNDLE/claude-settings.json" > "$config/settings.json"
    sed "s#__ORIGIN__#$1#g" "$JOURNAL_BUNDLE/claude-mcp.json" > "$config/journal-mcp.json"
    printf '%s\n' "$config"
}

# The token travels in the program's environment, never in an argument a process listing shows.
run_program() {
    local program CLAUDE_CONFIG_DIR JOURNAL_TOKEN JOURNAL_ORIGIN_FILE
    program=$1
    CLAUDE_CONFIG_DIR=$2
    JOURNAL_TOKEN=$3
    JOURNAL_ORIGIN_FILE="$JOURNAL_ORIGIN_FOLDER/origin"
    shift 3
    export CLAUDE_CONFIG_DIR JOURNAL_TOKEN JOURNAL_ORIGIN_FILE
    # The watcher follows the transcript for as long as this process, which becomes the program, lives.
    sh "$JOURNAL_BUNDLE/watch-transcript.sh" "$CLAUDE_CONFIG_DIR" "$$" > /dev/null 2>&1 &
    exec "$program" --setting-sources user --strict-mcp-config --mcp-config "$CLAUDE_CONFIG_DIR/journal-mcp.json" "$@"
}

main "$@"
