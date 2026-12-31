#!/bin/sh
# Starts a mock Claude in this terminal with the login of an account the journal holds, behind the real display:
# terminal-login.sh <folder> <root of the repository> <address of the journal>
# The mock writes down how it was signed in, what its folder shows and what stands in every process.
set -u

folder=$1
root=$2
JOURNAL_BUNDLE="$folder/bundle"
JOURNAL_SERVER_FOLDER="$folder/server"
JOURNAL_PROJECT_ROOT="$folder/project"
JOURNAL_ORIGIN_FILE="$folder/origin"
JOURNAL_TOKEN=token-of-the-run
JOURNAL_SWITCH_KEY=F12
SEEN="$folder/seen"
config="$folder/server/chats/run2"
# The user's own ways to sign in, one of which would win over the token.
ANTHROPIC_API_KEY=key-of-the-user
export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT JOURNAL_ORIGIN_FILE JOURNAL_TOKEN JOURNAL_SWITCH_KEY SEEN
export ANTHROPIC_API_KEY
unset JOURNAL_HEADLESS JOURNAL_DISPLAY_FOLDER

mkdir -p "$JOURNAL_BUNDLE/lib" "$JOURNAL_BUNDLE/bin" "$folder/tools" "$config" "$JOURNAL_PROJECT_ROOT"
for file in "$root"/domain/Terminals/resources/terminal/*.sh "$root"/domain/Terminals/resources/terminal/*.jq; do
    ln -s "$file" "$JOURNAL_BUNDLE/"
done
for file in "$root"/resources/terminal/lib/* "$root"/domain/Terminals/resources/terminal/lib/*.* \
    "$root"/domain/Projects/resources/terminal/lib/*.sh "$root"/resources/terminal-drivers/claude/lib/*.sh; do
    [ ! -f "$file" ] || ln -sf "$file" "$JOURNAL_BUNDLE/lib/"
done
printf '%s\n' "$3" > "$JOURNAL_ORIGIN_FILE"
printf '{"oauthAccount":{"emailAddress":"ada@example.com"},"projects":{}}\n' > "$config/.claude.json"
printf '{}\n' > "$config/settings.json"

cat > "$folder/tools/claude" <<'MOCK'
#!/bin/sh
token=$(cat <&"$CLAUDE_CODE_OAUTH_TOKEN_FILE_DESCRIPTOR")
{
    printf 'terminal=%s\n' "$([ -t 0 ] && echo yes)"
    printf 'token=%s\n' "$token"
    printf 'login folder=%s\n' "${CLAUDE_SECURESTORAGE_CONFIG_DIR-of the chat}"
    printf 'own key=%s\n' "${ANTHROPIC_API_KEY:-}"
    printf 'named account=%s\n' "$(jq -r '.oauthAccount.emailAddress // ""' "$CLAUDE_CONFIG_DIR/.claude.json")"
    printf 'login file=%s\n' "$(ls "$CLAUDE_CONFIG_DIR/login" /dev/shm/journal-login.* 2> /dev/null)"
} > "$SEEN"
cat /proc/[0-9]*/environ /proc/[0-9]*/cmdline 2> /dev/null | tr '\0' '\n' > "$SEEN.processes"
exit 7
MOCK
chmod +x "$folder/tools/claude"
PATH="$folder/tools:$PATH"

print_text() { printf '%s' "$1"; }
. "$JOURNAL_BUNDLE/lib/menu.sh"
print_text() { printf '%s' "$1"; }
. "$JOURNAL_BUNDLE/lib/signed-request.sh"
. "$JOURNAL_BUNDLE/lib/switch-key.sh"
. "$JOURNAL_BUNDLE/lib/headless.sh"
. "$JOURNAL_BUNDLE/lib/run-driver.sh"
. "$root/resources/terminal-drivers/claude/lib/drivers/claude.sh"

AGENT_LOGIN_KEY=key-of-the-launcher
pull_turn_login || exit 1
run_provider "$config" haiku low
printf 'status=%s\n' "$?" >> "$SEEN"
printf 'own key after=%s\n' "$ANTHROPIC_API_KEY" >> "$SEEN"
printf 'finished\n'
