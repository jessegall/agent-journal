#!/bin/sh
# What Claude Code writes in its transcript and tells no hook of: longer texts between two tools, commands in the
# background that ended with what they printed, and calls that were refused after the journal allowed them.
# journal-hook.sh reads this script and calls its first functions, once it read the facts of the hook in HOOK_...

# The most bytes sent of what a command in the background printed, from its end.
OUTPUT_BYTES=32768
# The words by which Claude marks a line: of a text that was kept, of a command in the background that ended, and of a call
# that failed.
KEPT_TEXT=staysIfReplyIsCut
NOTICE='<task-notification>'
FAILED_CALL='"is_error":true'

# Claude writes the line of a tool in its transcript about when it asks for the tool, after what the agent wrote before
# it, so that line has to be there, or what the agent wrote would be missed. A subagent writes in a transcript of its own.
is_transcript_ready() {
    find_marks "$1"
    # An agent without a window gives its words with its next hook, so none of its tools waits for that line.
    [ "$HOOK_MOMENT" = PreToolUse ] && [ -z "$HOOK_AGENT" ] && [ "${JOURNAL_HEADLESS:-}" != yes ] || return 0
    case "$HOOK_CALL" in toolu_*) has_mark "$1" "$HOOK_CALL" ;; esac
}

add_driver_facts() {
    [ -n "$HOOK_AGENT" ] || relay_kept_texts "$1" || :
    keep_transcript_end "$1"
    add_background_ends "$1"
    add_background_outputs "$1"
    add_refused_calls "$1"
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

keep_driver_facts() {
    keep_sent_outputs "$1"
}

# Claude Code shows a longer text its agent writes between two tools and tells no hook of it. It keeps only a summary, as a
# thought that stays when a reply is cut: each new one goes to the journal once, in the words that were kept. The ones a
# session began with, as one that goes on has, are noted as told. A terminal alone needs this: a container streams every
# text. A subagent writes in a transcript of its own.
relay_kept_texts() {
    local origin told text id
    [ -n "${JOURNAL_BUNDLE:-}" ] && [ -n "${CLAUDE_CONFIG_DIR:-}" ] && [ -d "$CLAUDE_CONFIG_DIR" ] || return 0
    [ -f "$1.transcript" ] || return 0
    told=$CLAUDE_CONFIG_DIR/texts-told
    # Only the lines that name the mark are read as JSON, each text with its id before it.
    if ! has_mark "$1.transcript" "$KEPT_TEXT" || ! grep -F "$KEPT_TEXT" "$1.transcript" > "$1.cut"; then
        [ -f "$told" ] || : > "$told"
        return 0
    fi
    jq -rR 'fromjson? // empty
        | select(.type == "assistant" and .staysIfReplyIsCut == true and .isSidechain != true)
        | {textId: .uuid, index: 0, writtenAt: .timestamp,
            words: ([.message.content[]? | select(.type == "thinking") | .thinking] | join("\n"))}
        | select(.words != "") | "\(.textId)\t\(tojson)"' "$1.cut" > "$1.texts" 2> /dev/null || return 0
    if [ ! -f "$told" ] || [ "$HOOK_MOMENT" = SessionStart ]; then
        cut -f 1 "$1.texts" > "$told" 2> /dev/null || :
        return 0
    fi
    [ -s "$1.texts" ] || return 0
    origin=$(read_origin) || return 0
    while IFS='	' read -r id text; do
        ! grep -qxF -- "$id" "$told" || continue
        printf '%s\n' "$text" > "$1.kept"
        # A text counts as told only once it arrived; one that did not goes again with the next hook.
        ! send_shown_text "$origin" "$1.kept" || printf '%s\n' "$id" >> "$told"
    done < "$1.texts"
}

# The last lines of the agent's transcript stand beside the payload for what no hook reports: those of its session already
# do, and a subagent has a transcript of its own beside that one.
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

# Claude notifies an agent at work that a command in the background ended by a line in the agent's transcript, and no
# hook reports it. The notices ride along with the hook, each with the end of its summary, where the exit code stands.
add_background_ends() {
    local ends
    has_mark "$1.transcript" "$NOTICE" && grep -F "$NOTICE" "$1.transcript" > "$1.notices" || return 0
    ends=$(jq -n -c -R '[inputs | fromjson? // empty | .attachment? | select(.type? == "queued_command") | .prompt | strings
        | capture("<tool-use-id>(?<call>[^<]+)</tool-use-id>.*?<status>(?<status>[^<]*)</status>.*?<summary>(?<summary>[^<]*)"; "p")
        | "<task-notification><tool-use-id>\(.call)</tool-use-id><status>\(.status)</status>"
            + "<summary>\(.summary[-200:])</summary></task-notification>"]' "$1.notices" 2> /dev/null) || return 0
    add_facts journal_background_ends "$ends" "$1"
}

# What such a command printed stands in a file the notice names. Its end rides along with the hook, once for each command,
# read from the notices in the prompt and in the transcript.
add_background_outputs() {
    local call file sent
    [ -s "$1.notices" ] || [ "$HOOK_NAMES_OUTPUT" = true ] || return 0
    sent=$(name_sent_outputs)
    {
        jq -c '.prompt? // empty' "$1"
        [ ! -f "$1.notices" ] || jq -cR 'fromjson? // empty | .attachment?
            | select(.type? == "queued_command") | .prompt' "$1.notices"
    } 2> /dev/null | jq -r 'strings
        | scan("<tool-use-id>([^<]+)</tool-use-id>\\s*<output-file>([^<]+)</output-file>")
        | @tsv' > "$1.files" 2> /dev/null || return 0
    [ -s "$1.files" ] || return 0
    printf '{}' > "$1.outputs"
    while IFS='	' read -r call file; do
        is_task_output "$file" || continue
        ! grep -qxF -- "$call" "$sent" 2> /dev/null || continue
        tail -c "$OUTPUT_BYTES" "$file" 2> /dev/null | tr -d '\000' > "$1.output"
        jq --arg call "$call" --rawfile text "$1.output" '. + {($call): $text}' "$1.outputs" > "$1.outputs.next" &&
            mv "$1.outputs.next" "$1.outputs" || return 0
    done < "$1.files"
    add_facts journal_background_outputs "$(cat "$1.outputs")" "$1"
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

# Notes which outputs reached the journal, so none goes again with the next hook.
keep_sent_outputs() {
    [ -f "$1.outputs" ] || return 0
    { jq -r 'keys[]' "$1.outputs" >> "$(name_sent_outputs)"; } 2> /dev/null || :
}

# The file that names the commands of which the output was sent.
name_sent_outputs() {
    printf '%s/outputs-sent\n' "${CLAUDE_CONFIG_DIR:-$HOME/.claude}"
}

# Claude looks at a call itself after the journal allowed it, and no hook reports that it refused to run it, or that the
# user did. Their ids ride along with the hook; the answer of a command that ran and failed opens with its exit code.
add_refused_calls() {
    local calls
    has_mark "$1.transcript" "$FAILED_CALL" && grep -F "$FAILED_CALL" "$1.transcript" > "$1.errors" || return 0
    calls=$(jq -n -c -R '[inputs | fromjson? // empty | .message?.content? | arrays | .[]
        | select(.type? == "tool_result" and .is_error? == true)
        | select([.content | strings, (arrays | .[].text?)] | map(strings) | join("") | startswith("Exit code") | not)
        | .tool_use_id | strings]' "$1.errors" 2> /dev/null) || return 0
    add_facts journal_refused_calls "$calls" "$1"
}
