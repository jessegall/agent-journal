#!/bin/sh
# What Claude Code writes in its transcript and gives no hook: longer texts between two tools, commands in the
# background that ended with what they printed, and calls that were refused after the journal allowed them.
# journal-hook.sh reads this script and calls its first functions, once it read the facts of the hook in HOOK_...

# The most bytes sent of what a command in the background printed, from its end.
OUTPUT_BYTES=32768
# The words by which Claude marks a line: of a text that was kept, of a command in the background that ended, and of a call
# that failed.
KEPT_TEXT=staysIfReplyIsCut
NOTICE='<task-notification>'
FAILED_CALL='"is_error":true'

# One line for each fact the journal does not have yet: what it is, its id, and the fact itself. The exit code of a command
# in the background stands at the end of its summary, and the answer of one that ran and failed opens with it, so that is
# no refused call.
FIND_NEWS='
def ids: split("\n") | map({(.): true}) | add // {};
($told | ids) as $told | ($sent | ids) as $sent | ($printed | ids) as $printed
| def outputs: strings
    | scan("<tool-use-id>([^<]+)</tool-use-id>\\s*<output-file>([^<]+)</output-file>")
    | select($printed[.[0]] | not) | "output\t\(.[0])\t\(.[1])";
def text: select($texts == "yes" and .type == "assistant" and .isSidechain != true and ($told[.uuid // ""] | not))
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
($received[0]?.prompt? | outputs),
(inputs | select(contains($kept) or contains($notice) or contains($failed)) | fromjson? // empty
    | if .staysIfReplyIsCut == true then text
      elif .attachment?.type? == "queued_command" then .attachment.prompt | ended, outputs
      else .message?.content? | refused end)'

# Claude writes the line of a tool in its transcript about when it asks for the tool, after what the agent wrote before
# it, so that line has to be there, or what the agent wrote would be missed. A native agent has a transcript of its own.
is_transcript_ready() {
    find_marks "$1"
    # An agent without a window gives its words with its next hook, so none of its tools waits for that line.
    [ "$HOOK_MOMENT" = PreToolUse ] && [ -z "$HOOK_AGENT" ] && [ "${JOURNAL_HEADLESS:-}" != yes ] || return 0
    case "$HOOK_CALL" in toolu_*) has_mark "$1" "$HOOK_CALL" ;; esac
}

# Adds what is new to the hook, and sends each new text apart. The texts a session began with, as one that goes on has,
# count as told. A terminal alone needs the texts: a container streams every one, and a native agent has none of its own.
add_driver_facts() {
    local config=${CLAUDE_CONFIG_DIR:-$HOME/.claude} texts=no type id fact ends='' refused=''
    keep_transcript_end "$1"
    if [ -z "$HOOK_AGENT" ] && [ -n "${JOURNAL_BUNDLE:-}" ] && [ -n "${CLAUDE_CONFIG_DIR:-}" ] && [ -d "$config" ]; then
        texts=yes
    fi
    : > "$1.news"
    find_news "$1" "$config" "$texts" || :
    while IFS='	' read -r type id fact; do
        case "$type" in
            text) relay_kept_text "$1" "$config/texts-told" "$id" "$fact" ;;
            end) ends="${ends:+$ends, }$fact" && printf '%s\n' "$id" >> "$1.sending" ;;
            refused) refused="${refused:+$refused, }$fact" && printf '%s\n' "$id" >> "$1.sending" ;;
            output) add_output "$1" "$id" "$fact" ;;
        esac
    done < "$1.news"
    note_ids "$1.earlier" "$config/texts-told"
    [ "$texts" = no ] || [ ! -f "$1.transcript" ] || [ -f "$config/texts-told" ] || : > "$config/texts-told"
    add_facts journal_background_ends "${ends:+[$ends]}" "$1"
    add_facts journal_refused_calls "${refused:+[$refused]}" "$1"
    [ ! -f "$1.outputs" ] || add_facts journal_background_outputs "$(cat "$1.outputs")" "$1"
}

# Leaves the facts the journal does not have yet in a file. Most hooks have no mark to look at, and then nothing is
# started: find_news <received> <the folder of Claude> <whether it needs the texts>
find_news() {
    local prompt=/dev/null transcript=$1.transcript told=$2/texts-told sent=$2/calls-sent printed=$2/outputs-sent
    [ "$HOOK_NAMES_OUTPUT" != true ] || prompt=$1
    has_mark "$transcript" "$KEPT_TEXT" || has_mark "$transcript" "$NOTICE" || has_mark "$transcript" "$FAILED_CALL" ||
        transcript=/dev/null
    [ "$prompt" != /dev/null ] || [ "$transcript" != /dev/null ] || return 0
    [ -f "$told" ] || told=/dev/null
    [ -f "$sent" ] || sent=/dev/null
    [ -f "$printed" ] || printed=/dev/null
    jq -nrR --arg kept "$KEPT_TEXT" --arg notice "$NOTICE" --arg failed "$FAILED_CALL" --arg texts "$3" \
        --rawfile told "$told" --rawfile sent "$sent" --rawfile printed "$printed" --slurpfile received "$prompt" \
        "$FIND_NEWS" "$transcript" > "$1.news" 2> /dev/null
}

# Leaves which of the marks that all below looks for stand in a transcript in a file beside it. One look for all of them,
# as most hooks find none and each look starts a program.
find_marks() {
    grep -oF -e "${HOOK_CALL:-$KEPT_TEXT}" -e "$KEPT_TEXT" -e "$NOTICE" -e "$FAILED_CALL" "$1" > "$1.marks" || :
}

# Whether the mark stands in the transcript: has_mark <transcript> <mark>
has_mark() {
    local mark
    [ -f "$1.marks" ] || return 1
    while IFS= read -r mark; do
        [ "$mark" != "$2" ] || return 0
    done < "$1.marks"
    return 1
}

# Sends a text, which counts as told only once it arrived: one that did not goes again with the next hook. Those from
# before this session are only noted: relay_kept_text <received> <the file of what was told> <id> <text as JSON>
relay_kept_text() {
    local origin
    if [ ! -f "$2" ] || [ "$HOOK_MOMENT" = SessionStart ]; then
        printf '%s\n' "$3" >> "$1.earlier"
        return 0
    fi
    printf '%s\n' "$4" > "$1.kept"
    origin=$(read_origin) || return 0
    ! send_shown_text "$origin" "$1.kept" || printf '%s\n' "$3" >> "$2"
}

# The last lines of the agent's transcript stand beside the payload for what no hook reports: those of its session already
# do, and a native agent has a transcript of its own beside that one.
keep_transcript_end() {
    local transcript
    [ -n "$HOOK_AGENT" ] || return 0
    [ ! -f "$1.transcript" ] || mv "$1.transcript" "$1.session"
    case "$HOOK_AGENT" in *[!A-Za-z0-9_-]*) return 0 ;; esac
    transcript="${HOOK_TRANSCRIPT%.jsonl}/subagents/agent-$HOOK_AGENT.jsonl"
    [ -f "$transcript" ] || return 0
    keep_last_lines "$transcript" "$1.transcript"
    find_marks "$1.transcript"
}

# Adds the end of what a command in the background printed, once for each command: add_output <received> <call> <file>
add_output() {
    is_task_output "$3" || return 0
    [ -f "$1.outputs" ] || printf '{}' > "$1.outputs"
    tail -c "$OUTPUT_BYTES" "$3" 2> /dev/null | tr -d '\000' > "$1.output"
    jq --arg call "$2" --rawfile text "$1.output" '. + {($call): $text}' "$1.outputs" > "$1.outputs.next" || return 0
    mv "$1.outputs.next" "$1.outputs"
    printf '%s\n' "$2" >> "$1.printing"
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
    local config=${CLAUDE_CONFIG_DIR:-$HOME/.claude}
    note_ids "$1.sending" "$config/calls-sent"
    note_ids "$1.printing" "$config/outputs-sent"
}

# Adds the ids of a file to those of another: note_ids <from> <to>
note_ids() {
    local id
    [ -f "$1" ] || return 0
    while read -r id; do
        printf '%s\n' "$id"
    done < "$1" 2> /dev/null >> "$2" || :
}
