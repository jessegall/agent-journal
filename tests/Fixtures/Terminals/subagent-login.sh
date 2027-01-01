#!/bin/sh
# Runs one turn of a subagent on the user's machine with a mock Claude, which writes down how it was signed in, what its
# own shell commands can see of that, and what stands in the arguments and environments of every process:
# subagent-login.sh <folder> <root of the repository> <address of the journal> [refuses, for a mock that refuses the token]
set -u

folder=$1
root=$2
JOURNAL_BUNDLE="$folder/bundle"
JOURNAL_SERVER_FOLDER="$folder/server"
JOURNAL_PROJECT_ROOT="$folder/project"
JOURNAL_ORIGIN_FILE="$folder/origin"
JOURNAL_TOKEN=token-of-the-run
REFUSAL=${4:-}
SEEN="$folder/seen"
config="$folder/server/chats/run2"
export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT JOURNAL_ORIGIN_FILE JOURNAL_TOKEN REFUSAL SEEN
# The user's own ways to sign in, one of which would win over the token.
ANTHROPIC_API_KEY=key-of-the-user
AGENT_LOGIN_KEY=left-by-another
AGENT_LOGIN=left-by-another
export ANTHROPIC_API_KEY AGENT_LOGIN_KEY AGENT_LOGIN

mkdir -p "$JOURNAL_BUNDLE/lib/wake" "$JOURNAL_BUNDLE/bin" "$folder/tools" "$config" "$JOURNAL_PROJECT_ROOT"
printf '%s\n' "$3" > "$JOURNAL_ORIGIN_FILE"
printf '{"oauthAccount":{"emailAddress":"ada@example.com"},"projects":{}}\n' > "$config/.claude.json"
: > "$JOURNAL_BUNDLE/lib/project-tools-commands.sh"
: > "$JOURNAL_BUNDLE/lib/project-skills.sh"
cp "$root/resources/terminal-drivers/claude/lib/claude-login.sh" "$JOURNAL_BUNDLE/lib/"
cp "$root/resources/terminal-drivers/claude/lib/project-instructions.sh" "$JOURNAL_BUNDLE/lib/"
printf 'Count twice.\n' > "$JOURNAL_PROJECT_ROOT/CLAUDE.md"
cp "$root/domain/Terminals/resources/terminal/lib/newest-script.sh" "$JOURNAL_BUNDLE/lib/"
cp "$root/domain/Terminals/resources/terminal/lib/session-folder.sh" "$JOURNAL_BUNDLE/lib/"
cp "$root/resources/terminal-drivers/claude/lib/claude-settings.sh" "$JOURNAL_BUNDLE/lib/"
cp "$root/resources/terminal-drivers/claude/lib/wake/claude.sh" "$JOURNAL_BUNDLE/lib/wake/"

cat > "$JOURNAL_BUNDLE/wait-for-work.sh" <<'MOCK'
printf 'the work' > "$JOURNAL_DISPLAY_FOLDER/wake-line.next"
mv "$JOURNAL_DISPLAY_FOLDER/wake-line.next" "$JOURNAL_DISPLAY_FOLDER/wake-line"
printf '\n' 1<> "$JOURNAL_DISPLAY_FOLDER/wake"
while [ ! -e "$SEEN.done" ]; do sleep 0.1; done
: > "$2/disconnected"
MOCK

cat > "$folder/tools/claude" <<'MOCK'
#!/bin/sh
token=
[ -z "${CLAUDE_CODE_OAUTH_TOKEN_FILE_DESCRIPTOR:-}" ] || token=$(cat <&"$CLAUDE_CODE_OAUTH_TOKEN_FILE_DESCRIPTOR")
{
    printf 'prompt=%s\n' "$(head -n 1 | jq -r '.message.content')"
    printf 'token=%s\n' "$token"
    printf 'login folder=%s\n' "${CLAUDE_SECURESTORAGE_CONFIG_DIR-of the chat}"
    printf 'own key=%s\n' "${ANTHROPIC_API_KEY:-}"
    printf 'named account=%s\n' "$(jq -r '.oauthAccount.emailAddress // ""' "$CLAUDE_CONFIG_DIR/.claude.json")"
    # The chat's CLAUDE.md imports the file that holds the text, which Claude follows.
    read -r import < "$CLAUDE_CONFIG_DIR/CLAUDE.md"
    printf 'instructions=%s\n' "$(grep Count "${import#@}")"
    printf 'full at=%s, hooks say %s\n' "${CLAUDE_CODE_AUTO_COMPACT_WINDOW:-}" "${JOURNAL_CONTEXT_WINDOW:-}"
} > "$SEEN"
cat /proc/[0-9]*/environ /proc/[0-9]*/cmdline 2> /dev/null | tr '\0' '\n' > "$SEEN.processes"
if [ -n "$token" ] && [ "$REFUSAL" = refuses ]; then
    printf '{"type":"result","is_error":true,"api_error_status":401,"result":"Failed to authenticate. API Error: 401"}\n'
    exit 1
fi
printf '{"type":"result","is_error":false,"result":"done","session_id":"session-1"}\n'
: > "$SEEN.done"
MOCK
chmod +x "$folder/tools/claude"
PATH="$folder/tools:$PATH"

print_text() { printf '%s' "$1"; }
load_values() { printf '%s' '{"driver":"claude","token":"token-of-the-run","loginKey":"key-of-the-launcher"}'; }
prepare_subagent_folder() { printf '%s\n' "$JOURNAL_PROJECT_ROOT"; }
is_journal_reachable() { return 0; }
. "$root/domain/Terminals/resources/terminal/lib/start-screen.sh"
. "$root/resources/terminal/lib/signed-request.sh"
cp "$root/domain/Terminals/resources/terminal/give-way.sh" "$JOURNAL_BUNDLE/"
. "$root/resources/terminal/lib/copies-folder.sh"
. "$root/domain/Terminals/resources/terminal/lib/clean-copy.sh"
. "$root/domain/Terminals/resources/terminal/lib/busy-provider.sh"
. "$root/domain/Terminals/resources/terminal/lib/headless.sh"
. "$root/resources/terminal-drivers/claude/lib/drivers/claude.sh"
start_driver() { run_headless claude "$config" haiku low --skip; }

load_values > "$folder/values"
start_subagent "$3" < "$folder/values"
rm -f -- "$folder/values"
[ ! -e "$SEEN" ] || cat "$SEEN"
[ -z "$HEADLESS_REFUSED_ACCOUNT" ] || printf 'refused account=%s\n' "$HEADLESS_REFUSED_ACCOUNT"
printf 'failure=%s\n' "$HEADLESS_FAILURE"
