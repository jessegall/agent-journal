#!/bin/sh
# Runs a subagent through run_headless with a mock Codex and a mock waiter, which hands over two lines, stops the turn of
# a third and then ends the chat, or lets a fourth fail: headless-subagent.sh <folder> <root of the repository>
set -u

folder=$1
root=$2
JOURNAL_BUNDLE="$folder/bundle"
JOURNAL_SERVER_FOLDER="$folder/server"
JOURNAL_PROJECT_ROOT="$folder/my project"
config="$folder/server/chats/run2"
export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT

mkdir -p "$JOURNAL_BUNDLE/lib/sign-ins" "$JOURNAL_BUNDLE/bin" "$folder/tools" "$config" "$JOURNAL_PROJECT_ROOT"
: > "$JOURNAL_BUNDLE/lib/project-tools-commands.sh"
: > "$JOURNAL_BUNDLE/lib/project-skills.sh"
cp "$root/resources/terminal-drivers/codex/codex-config.toml" "$config/journal.toml"
cp "$root/domain/Terminals/resources/terminal/lib/newest-script.sh" "$JOURNAL_BUNDLE/lib/"
cp "$root/domain/Terminals/resources/terminal/lib/session-folder.sh" "$JOURNAL_BUNDLE/lib/"
cp "$root/resources/terminal/lib/end-programs.sh" "$JOURNAL_BUNDLE/lib/"
cp "$root/resources/terminal-drivers/codex/lib/sign-ins/codex.sh" "$JOURNAL_BUNDLE/lib/sign-ins/"

# The end of a session that a turn kept is logged where the turns are.
cat > "$JOURNAL_BUNDLE/journal-hook.sh" <<'MOCK'
printf '%s %s: %s\n' "$1" "$2" "$(cat)" >> "$JOURNAL_SERVER_FOLDER/chats/run2/turns"
MOCK

cat > "$JOURNAL_BUNDLE/wait-for-work.sh" <<'MOCK'
give() {
    while [ -e "$JOURNAL_DISPLAY_FOLDER/wake-line" ] || [ "$(grep -c . "$2/done")" != "$3" ]; do sleep 0.1; done
    # A line that waits holds back the end of the session, so it comes after the end of the turn before.
    while [ -n "${SESSION_ENDS:-}" ] && [ -z "${JOURNAL_KEEPS_RUN:-}" ] &&
        [ "$(grep -c SessionEnd "$2/turns" 2> /dev/null)" -lt "${4:-$3}" ]; do sleep 0.1; done
    printf '%s' "$1" > "$JOURNAL_DISPLAY_FOLDER/wake-line.next"
    mv "$JOURNAL_DISPLAY_FOLDER/wake-line.next" "$JOURNAL_DISPLAY_FOLDER/wake-line"
    printf '\n' 1<> "$JOURNAL_DISPLAY_FOLDER/wake"
}
[ "$3" != "$JOURNAL_PROJECT_ROOT" ] || : > "$2/waiter-in-project"
: > "$2/done"
give 'first line' "$2" 0
give 'second line' "$2" 1
give 'a long turn' "$2" 2
while [ ! -e "$2/long" ]; do sleep 0.1; done
: > "$JOURNAL_DISPLAY_FOLDER/interrupt"
printf '\n' 1<> "$JOURNAL_DISPLAY_FOLDER/wake"
while [ -e "$JOURNAL_DISPLAY_FOLDER/interrupt" ]; do sleep 0.1; done
[ "${AFTER:-}" != failure ] || { give 'broken' "$2" 2 3; sleep 20; }
: > "$2/disconnected"
MOCK

# With PROJECT_SERVERS set, the project's own settings of Codex name one server inside a running service and one beside it.
[ -z "${PROJECT_SERVERS:-}" ] || {
    mkdir -p "$JOURNAL_PROJECT_ROOT/.codex"
    printf '%s\n' '[mcp_servers."laravel-boost"]' 'command = "docker"' \
        'args = ["compose", "exec", "-T", "app", "php", "artisan", "boost:mcp"]' \
        '[mcp_servers.search]' 'command = "npx"' 'args = ["search-server"]' > "$JOURNAL_PROJECT_ROOT/.codex/config.toml"
}

printf '{"hooks":{"Stop":[{"hooks":[{"type":"command","command":"true"}]}]}}\n' > "$config/hooks.json"

# The mock Codex gives the hash of the journal's hook and of one of the project, or with OLD_CODEX set of none. With
# STUCK_CODEX set it neither answers nor ends, and with BROKEN_CODEX set it ends without reading or answering. With
# SIGNED_OUT set to 1 it says that nobody is signed in.
cat > "$folder/tools/codex" <<'MOCK'
#!/bin/sh
if [ "$1" = app-server ]; then
    [ -z "${BROKEN_CODEX:-}" ] || exit 1
    [ -z "${STUCK_CODEX:-}" ] || exec tail -f /dev/null
    [ -z "${OLD_CODEX:-}" ] || { printf '{"id":2,"error":{"code":-32601}}\n' && exit; }
    printf '{"id":2,"result":{"data":[{"hooks":[%s,%s]}]}}\n' \
        '{"key":"/chat/hooks.json:stop:0:0","source":"user","currentHash":"sha256:aa"}' \
        '{"key":"/project/hooks.json:stop:0:0","source":"project","currentHash":"sha256:bb"}'
    exit
fi
[ "$1" != login ] || exit "${SIGNED_OUT:-0}"
prompt=$(cat)
settings=$(sed -e '/^\[/,$d' -e '/^$/d' -e '/^#/d' "$CODEX_HOME/config.toml" | paste -sd ' ' -)
printf '%s [%s] < %s\n' "$*" "$settings" "$prompt" >> "$CODEX_HOME/turns"
[ -z "${SESSION_ENDS:-}" ] || printf 'end of %s\n' "$prompt" > "$JOURNAL_SESSION_END_FILE"
[ -z "${SHOW_PLACE:-}" ] || printf 'place=%s\n' "$(nice)" >> "$CODEX_HOME/turns"
printf '{"type":"thread.started","thread_id":"thread-1"}\n'
case "$prompt" in
    'a long turn') : > "$CODEX_HOME/long" && sleep 60 ;;
    broken) printf '{"type":"turn.failed","error":{"message":"Not signed in."}}\n' && exit 1 ;;
esac
echo done >> "$CODEX_HOME/done"
MOCK
chmod +x "$folder/tools/codex"
PATH="$folder/tools:$PATH"

print_text() { printf '%s' "$1"; }
# The journal gives the size of the context, or none, as CONTEXT_WINDOW says.
JOURNAL_ORIGIN_FILE="$folder/origin"
JOURNAL_TOKEN=token-of-the-run
export JOURNAL_ORIGIN_FILE JOURNAL_TOKEN
: > "$JOURNAL_ORIGIN_FILE"
send_signed() {
    # From the second turn on, the user chose what NEXT_CHOICE names.
    [ -z "${NEXT_CHOICE:-}" ] || [ ! -s "$config/done" ] ||
        printf 'HTTP/1.1 200 OK\r\nJournal-Turn-Choice: %s\r\n\r\n' "$NEXT_CHOICE" > "$config/turn-settings"
    printf '%s' "${CONTEXT_WINDOW:-}"
}
# The journal answers at the look ANSWERS_AT names, or at once; each look before the first turn is counted.
is_journal_reachable() {
    [ -s "$config/turns" ] || echo look >> "$config/looks"
    [ "$(grep -c . "$config/looks")" -ge "${ANSWERS_AT:-1}" ]
}
# The script looks once a second; here ten times as often.
sleep() { command sleep 0.1; }
. "$root/resources/terminal/lib/copies-folder.sh"
. "$root/domain/Terminals/resources/terminal/lib/clean-copy.sh"
. "$root/domain/Terminals/resources/terminal/lib/busy-provider.sh"
. "$root/domain/Terminals/resources/terminal/lib/machine-mark.sh"
. "$root/domain/Terminals/resources/terminal/lib/headless.sh"
. "$root/resources/terminal-drivers/codex/lib/drivers/codex.sh"

# shellcheck disable=SC2086
run_headless codex "$config" gpt-6-luna low ${SKIP_FLAG---skip}
[ ! -e "$config/waiter-in-project" ] || echo 'waiter works in the project' >> "$config/turns"
[ -z "${SHOW_TRUST:-}" ] || sed -n '/^\[hooks/,$p' "$config/config.toml" | sed '/^$/d' >> "$config/turns"
[ -z "${ANSWERS_AT:-}" ] || printf 'looks=%s\n' "$(grep -c . "$config/looks")" >> "$config/turns"
printf 'failure=%s\n' "$HEADLESS_FAILURE" >> "$config/turns"
cat "$config/turns"
