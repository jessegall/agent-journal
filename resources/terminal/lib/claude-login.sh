# Prepares Claude Code's private state on the host that runs the chat.

write_claude_state() {
    local config=$1 folder linked account
    folder=$(pwd -P) || return 1
    linked="$JOURNAL_LINK_FOLDER/folder.json"
    account="$HOME/.claude.json"
    if [ ! -r "$linked" ]; then linked=/dev/null; fi
    if [ ! -r "$account" ]; then account=/dev/null; fi
    jq -n --arg folder "$folder" --rawfile link "$linked" --rawfile account "$account" \
        -f "$JOURNAL_BUNDLE/claude-state.jq" > "$config/.claude.json"
}

copy_claude_login() (
    local config=$1 staged
    umask 077
    staged=$(mktemp "$config/.credentials.XXXXXXXX") || return 1
    trap 'rm -f -- "$staged"' EXIT
    trap 'exit 1' HUP INT TERM
    if [ "$(uname -s)" = Darwin ] && read_claude_keychain > "$staged" && has_claude_login "$staged"; then
        mv -f "$staged" "$config/.credentials.json"
        return $?
    fi

    if [ -r "$HOME/.claude/.credentials.json" ]; then
        cat "$HOME/.claude/.credentials.json" > "$staged" 2>/dev/null || return 1
        if has_claude_login "$staged"; then
            mv -f "$staged" "$config/.credentials.json"
            return $?
        fi
    fi

    return 0
)

read_claude_keychain() {
    local account
    account=$(id -un) || return 1
    security find-generic-password -s "Claude Code-credentials" -a "$account" -w 2>/dev/null
}

has_claude_login() {
    jq -e -s 'length == 1 and (.[0].claudeAiOauth.accessToken | type == "string" and length > 0)' "$1" >/dev/null 2>&1
}
