#!/bin/sh
# What Claude Code writes in its transcript and gives no hook: longer texts between two tools, commands in the
# background that ended with what they printed, and calls that were refused after the journal allowed them.
# journal-hook.sh reads this script before the hook, and looks for FIND_NEWS in the new lines of the transcript.

# The most bytes sent of what a command in the background printed, from its end.
OUTPUT_BYTES=32768

# One line for each fact the journal does not have yet: what it is, its id, and the fact itself. The exit code of a command
# in the background stands at the end of its summary, and the answer of one that ran and failed opens with it, so that is
# no refused call.
FIND_NEWS='
def ids: split("\n") | map({(.): true}) | add // {};
($told | ids) as $told | ($sent | ids) as $sent | ($printed | ids) as $printed
| (if ($hook.agent_id | text) == "" then $texts else "no" end) as $texts
| def outputs: strings
    | scan("<tool-use-id>([^<]+)</tool-use-id>\\s*<output-file>([^<]+)</output-file>")
    | select($printed[.[0]] | not) | "output\t\(.[0])\t\(.[1])";
def kept: select($texts == "yes" and .type == "assistant" and .isSidechain != true and ($told[.uuid // ""] | not))
    | {textId: .uuid, index: 0, writtenAt: .timestamp,
        words: ([.message.content[]? | select(.type == "thinking") | .thinking] | join("\n"))}
    | select(.words != "") | "text\t\(.textId)\t\(tojson)";
def ended: strings
    | capture("<tool-use-id>(?<call>[^<]+)</tool-use-id>.*?<status>(?<status>[^<]*)</status>.*?<summary>(?<summary>[^<]*)"; "p")
    | select($sent[.call] | not)
    | ("<task-notification><tool-use-id>\(.call)</tool-use-id><status>\(.status)</status>"
        + "<summary>\(.summary[-200:])</summary></task-notification>") as $notice
    | "end\t\(.call)\t\($notice | tojson)";
def refused: arrays | .[]
    | select(.type? == "tool_result" and .is_error? == true)
    | select([.content | strings, (arrays | .[].text?)] | map(strings) | join("") | startswith("Exit code") | not)
    | .tool_use_id | strings | select($sent[.] | not) | "refused\t\(.)\t\(tojson)";
($hook.prompt? | outputs),
(.[] | select(contains("staysIfReplyIsCut") or contains("<task-notification>") or contains("\"is_error\":true"))
    | fromjson? // empty
    | if .staysIfReplyIsCut == true then kept
      elif .attachment?.type? == "queued_command" then .attachment.prompt | ended, outputs
      else .message?.content? | refused end)'

# The ends and the refused calls, whose facts stand behind the second tab as JSON.
NEWS_FACTS='def facts_of($type): map(select(startswith($type + "\t")) | split("\t")[2:] | join("\t") | fromjson);
    {journal_background_ends: facts_of("end"), journal_refused_calls: facts_of("refused")}
    | with_entries(select(.value != []))'

CLAUDE_FOLDER=${CLAUDE_CONFIG_DIR:-$HOME/.claude}
# The ids that go with this hook and count as sent once the journal has it, and those that count as told already.
SENDING='' PRINTING='' EARLIER=''

# The folder of the chat, which is Claude's own.
find_look_folder() {
    LOOK_FOLDER=$CLAUDE_FOLDER
}

# The files with the ids of what the journal has. A terminal alone needs the texts: a container streams every one, and a
# native agent has none of its own.
prepare_driver_news() {
    if [ -n "${JOURNAL_BUNDLE:-}" ] && [ -n "${CLAUDE_CONFIG_DIR:-}" ] && [ -d "$CLAUDE_FOLDER" ]; then
        WANTS_TEXTS=yes
    fi
    [ ! -f "$CLAUDE_FOLDER/texts-told" ] || TOLD_FILE=$CLAUDE_FOLDER/texts-told
    [ ! -f "$CLAUDE_FOLDER/calls-sent" ] || SENT_FILE=$CLAUDE_FOLDER/calls-sent
    [ ! -f "$CLAUDE_FOLDER/outputs-sent" ] || PRINTED_FILE=$CLAUDE_FOLDER/outputs-sent
}

# The transcript of the session already stands in the hook. A native agent has one of its own beside that one, which
# says nothing of the context of the session.
find_transcript() {
    OWN_TRANSCRIPT=$LOOK_TRANSCRIPT READS_USAGE=yes
    [ -n "$LOOK_AGENT" ] || return 0
    READS_USAGE=no
    case "$LOOK_AGENT" in
        *[!A-Za-z0-9_-]*) OWN_TRANSCRIPT='' ;;
        *) OWN_TRANSCRIPT="${LOOK_TRANSCRIPT%.jsonl}/subagents/agent-$LOOK_AGENT.jsonl" ;;
    esac
}

# Adds what is new to the hook, and sends each new text apart. The texts a session began with, as one that goes on has,
# count as told.
add_driver_facts() {
    local type id fact
    while IFS='	' read -r type id fact; do
        case "$type" in
            text) relay_kept_text "$id" "$fact" ;;
            end | refused) SENDING="$SENDING$id$NEWLINE" ;;
            output) ! add_output "$id" "$fact" || PRINTING="$PRINTING$id$NEWLINE" ;;
        esac
    done <<EOF
$LOOK_NEWS
EOF
    note_ids "$EARLIER" "$CLAUDE_FOLDER/texts-told"
    # From here on each text is new, also in a transcript that holds nothing yet.
    if [ "$WANTS_TEXTS" = yes ] && [ "$HOOK_MOMENT" != PreToolUse ] && [ -z "$HOOK_AGENT" ] &&
        [ -f "$OWN_TRANSCRIPT" ] && [ ! -f "$CLAUDE_FOLDER/texts-told" ]; then
        : > "$CLAUDE_FOLDER/texts-told"
    fi
}

# Sends a text, which counts as told only once it arrived: one that did not goes again with the next hook. Those from
# before this session are only noted: relay_kept_text <id> <text as JSON>
relay_kept_text() {
    local origin
    if [ ! -f "$CLAUDE_FOLDER/texts-told" ] || [ "$HOOK_MOMENT" = SessionStart ]; then
        EARLIER="$EARLIER$1$NEWLINE"
        return 0
    fi
    if origin=$(read_origin) && send_shown_text "$origin" "$2"; then
        printf '%s\n' "$1" >> "$CLAUDE_FOLDER/texts-told"
    else
        LOOK_HOLDS=yes
    fi
}

# Adds the end of what a command in the background printed to the hook, under its call: add_output <call> <file>
add_output() {
    is_task_output "$2" || return 1
    exec 5<<EOF
$(tail -c "$OUTPUT_BYTES" "$2" 2> /dev/null | tr -d '\000' && printf '.')
EOF
    add_fact '{journal_background_outputs: ((.journal_background_outputs // {}) + {($call): $text[:-2]})}' \
        --arg call "$1" --rawfile text /dev/fd/5
}

# Whether the file is one Claude keeps the output of its commands in, and holds something; a notice that names any other
# file is not followed.
is_task_output() {
    case "$1" in
        *..*) return 1 ;;
        /*/claude-*/tasks/*.output) [ -f "$1" ] && [ ! -L "$1" ] && [ -s "$1" ] ;;
        *) return 1 ;;
    esac
}

# Notes what reached the journal with this hook, so none of it goes again with the next one.
keep_driver_facts() {
    note_ids "$SENDING" "$CLAUDE_FOLDER/calls-sent"
    note_ids "$PRINTING" "$CLAUDE_FOLDER/outputs-sent"
}

# Adds ids, each on a line, to those of a file: note_ids <ids> <file>
note_ids() {
    [ -n "$1" ] || return 0
    { printf '%s' "$1" >> "$2"; } 2> /dev/null || :
}
