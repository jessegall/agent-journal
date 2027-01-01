#!/bin/sh
# Runs one turn of an agent without a window past a provider that has no room, with a mock of the driver, and writes
# each call of the driver with its session and its prompt: busy-provider.sh <folder> <root of the repository> <driver> <case>
# "waits" has the first model refuse and then say nothing, "ends" has it give up by itself, "worked" has it do so after
# a tool, "none" has no model answer in the first round, "never" none at all, "again" has the same model answer the
# second time, and "other" has the turn fail on something else.
set -u

folder=$1
root=$2
driver=$3
CASE=$4
HOME=$folder
JOURNAL_BUNDLE="$folder/bundle"
JOURNAL_SERVER_FOLDER="$folder/server"
JOURNAL_PROJECT_ROOT="$folder/project"
JOURNAL_DISPLAY_FOLDER="$folder/display"
JOURNAL_CHAT_FOLDER="$folder/chat"
CALLS="$folder/calls"
export HOME JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT JOURNAL_DISPLAY_FOLDER JOURNAL_CHAT_FOLDER CASE CALLS
mkdir -p "$JOURNAL_BUNDLE" "$folder/chat" "$JOURNAL_PROJECT_ROOT" "$JOURNAL_DISPLAY_FOLDER"
: > "$CALLS"

# shellcheck disable=SC1091
. "$root/installer/lib/client.sh"
copy_client_files "$root" "$JOURNAL_BUNDLE"

case $driver in
    claude)
        REFUSED='{"type":"system","subtype":"api_retry","attempt":1,"max_retries":10,"error_status":529,"error":"overloaded"}'
        WORKED='{"type":"assistant","message":{"content":[{"type":"tool_use"}]},"session_id":"thread-1"}'
        ANSWERED='{"type":"result","is_error":false,"result":"done","session_id":"thread-1"}'
        ENDED='{"type":"result","is_error":true,"result":"Overloaded"}'
        FAILED='{"type":"result","is_error":true,"result":"Not signed in."}'
        ;;
    codex)
        REFUSED='{"type":"error","message":"Reconnecting... 1/5 (server overloaded)"}'
        WORKED='{"type":"item.completed","item":{"id":"item_1","type":"command_execution","command":"ls"}}'
        ANSWERED='{"type":"turn.completed","usage":{}}'
        ENDED='{"type":"turn.failed","error":{"message":"The server is overloaded."}}'
        FAILED='{"type":"turn.failed","error":{"message":"Not signed in."}}'
        ;;
esac
export REFUSED WORKED ANSWERED ENDED FAILED

# The journal ends the run of a chat once it gets the hook of the end of its session; the waiter is then refused and
# says so in the chat folder.
mkdir -p "$folder/tools"
cat > "$folder/tools/curl" <<'MOCK'
#!/bin/sh
cat < /dev/null
case "$*" in
    */hooks/claude | */hooks/codex)
        : > "$JOURNAL_CHAT_FOLDER/disconnected"
        printf '\n' 1<> "$JOURNAL_DISPLAY_FOLDER/wake"
        ;;
esac
printf '200'
MOCK
chmod +x "$folder/tools/curl"
PATH="$folder/tools:$PATH"
export PATH

# The mock Claude reads the line that gives it its prompt, as its input stays open for more. Like the real program, it
# sends the end of its session however it ends, also when it is stopped.
cat > "$folder/program" <<'MOCK'
end_session() {
    printf '{"session_id":"thread-1","hook_event_name":"SessionEnd","reason":"other"}' |
        sh "$JOURNAL_BUNDLE/journal-hook.sh" "$DRIVER" SessionEnd > /dev/null 2>&1
}
trap 'end_session; exit 143' TERM
case $DRIVER in
    claude) prompt=$(head -n 1 | jq -r '.message.content') ;;
    *) prompt=$(cat) ;;
esac
printf '%s in %s < %s\n' "$1" "${2:-a new session}" "$prompt" >> "$CALLS"
number=$(grep -c . "$CALLS")
case $CASE/$1/$number in
    waits/first/* | worked/first/1 | none/*/[12])
        printf '{"type":"thread.started","thread_id":"thread-1"}\n'
        [ "$CASE" != worked ] || printf '%s\n' "$WORKED"
        printf '%s\n' "$REFUSED"
        sleep 60 &
        wait "$!"
        ;;
    ends/first/* | never/* | again/first/1) printf '%s\n%s\n' "$REFUSED" "$ENDED" && end_session && exit 1 ;;
    other/*) printf '%s\n' "$FAILED" && end_session && exit 1 ;;
esac
printf '%s\n' "$ANSWERED"
end_session
MOCK

# shellcheck disable=SC1090
. "$JOURNAL_BUNDLE/lib/busy-provider.sh"
. "$JOURNAL_BUNDLE/lib/headless.sh"
. "$JOURNAL_BUNDLE/lib/running-chats.sh"
# shellcheck disable=SC1090
. "$JOURNAL_BUNDLE/lib/drivers/$driver.sh"
# shellcheck disable=SC1090
. "$JOURNAL_BUNDLE/lib/wake/$driver.sh"
DRIVER=$driver
export DRIVER
JOURNAL_TOKEN=token
export JOURNAL_TOKEN JOURNAL_ORIGIN_FILE
JOURNAL_ORIGIN_FILE="$folder/origin"
printf 'http://journal\n' > "$JOURNAL_ORIGIN_FILE"
send_signed() { printf 'the chat is told: %s %s\n' "$6" "$8" >> "$folder/told"; }
print_text() { printf '%s' "$1"; }
run_turn() { run_in_new_group sh "$folder/program" "$2" "$4"; }
# Codex says by its own command whether somebody is signed in; here somebody is.
codex() { [ "$1 $2" = "login status" ]; }
# The launcher waits seconds; here a moment, and the first model has no second try.
sleep() { if [ "$1" = "$REFUSED_SECONDS" ]; then /bin/sleep 0.6; else /bin/sleep 0.2; fi; }
BUSY_SECONDS=0
[ "$CASE" != again ] || BUSY_SECONDS=30
START_OTHER_MODELS=second

mkfifo "$JOURNAL_DISPLAY_FOLDER/wake"
exec 7<> "$JOURNAL_DISPLAY_FOLDER/wake"
printf 'the work' > "$folder/chat/prompt"
run_patient_turn "$folder/chat" first low '' && ending=answered || ending=$(read_turn_failure "$folder/chat")
cat "$CALLS"
printf '%s\n' "$ending"
[ -z "$HEADLESS_NO_ROOM" ] || echo 'the journal is told there is no room'
wait
[ ! -e "$folder/told" ] || cat "$folder/told"
[ -z "$FOLLOW_READER$FOLLOW_PICKER" ] && echo 'nothing follows it any more'
