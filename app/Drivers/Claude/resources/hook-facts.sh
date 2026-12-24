#!/bin/sh
# What Claude Code writes in its transcript and tells no hook of: longer texts between two tools, commands in the
# background that ended with what they printed, and calls that were refused after the journal allowed them.
# journal-hook.sh reads this script and calls its first three functions.

# The most bytes sent of what a command in the background printed, from its end.
OUTPUT_BYTES=32768

follow_transcript() {
    await_tool_line "$1" "$2"
    relay_kept_texts "$1" "$2" || :
}

add_driver_facts() {
    keep_transcript_end "$1"
    add_background_ends "$1"
    add_background_outputs "$1"
    add_refused_calls "$1"
}

keep_driver_facts() {
    keep_sent_outputs "$1"
}

# Claude writes the line of a tool in its transcript about when it asks for the tool, after what the agent wrote before
# it: half a second is given for that line, so what the agent wrote is not missed. A subagent writes in a transcript of
# its own.
await_tool_line() {
    local tool_use attempt=0
    tool_use=$(jq -r 'select(.hook_event_name == "PreToolUse" and (.agent_id | not)) | .tool_use_id // empty' "$1" 2> /dev/null) || return 0
    case "$tool_use" in toolu_*) ;; *) return 0 ;; esac
    # The tool's line is among the newest: tail reads only the last lines from the end of the file, not the whole tail.
    until tail -n 20 "$2" | grep -qF -- "$tool_use"; do
        attempt=$((attempt + 1))
        [ "$attempt" -lt 10 ] || return 0
        sleep 0.05
    done
}

# Claude Code shows a longer text its agent writes between two tools and tells no hook of it. It keeps only a summary, as a
# thought that stays when a reply is cut: each new one goes to the journal once, in the words that were kept. The ones a
# session began with, as one that goes on has, are noted as told. A terminal alone needs this: a container streams every
# text. A subagent writes in a transcript of its own.
relay_kept_texts() {
    local origin told texts text id
    [ -n "${JOURNAL_BUNDLE:-}" ] && [ -n "${CLAUDE_CONFIG_DIR:-}" ] && [ -d "$CLAUDE_CONFIG_DIR" ] || return 0
    jq -e '.agent_id | not' "$1" > /dev/null 2>&1 || return 0
    told=$CLAUDE_CONFIG_DIR/texts-told
    texts=$(tail -c 262144 "$2" | jq -cR 'fromjson? // empty
        | select(.type == "assistant" and .staysIfReplyIsCut == true and .isSidechain != true)
        | {textId: .uuid, index: 0, writtenAt: .timestamp,
            words: ([.message.content[]? | select(.type == "thinking") | .thinking] | join("\n"))}
        | select(.words != "")' 2> /dev/null) || return 0
    if [ ! -f "$told" ] || jq -e '.hook_event_name == "SessionStart"' "$1" > /dev/null 2>&1; then
        printf '%s\n' "$texts" | jq -r '.textId // empty' > "$told" 2> /dev/null || :
        return 0
    fi
    [ -n "$texts" ] || return 0
    origin=$(read_origin) || return 0
    printf '%s\n' "$texts" | while IFS= read -r text; do
        id=$(printf '%s\n' "$text" | jq -r '.textId')
        ! grep -qxF -- "$id" "$told" || continue
        printf '%s\n' "$text" > "$1.kept"
        # A text counts as told only once it arrived; one that did not goes again with the next hook.
        ! send_shown_text "$origin" "$1.kept" || printf '%s\n' "$id" >> "$told"
    done
}

# The last lines of the agent's transcript stand beside the payload for what no hook reports; a subagent has one of its
# own beside that of its session.
keep_transcript_end() {
    local transcript
    transcript=$(jq -r '(.transcript_path // "") as $path | (.agent_id // "" | gsub("[^A-Za-z0-9_-]"; "")) as $agent
        | if $path == "" or $agent == "" then $path
          else ($path | rtrimstr(".jsonl")) + "/subagents/agent-" + $agent + ".jsonl" end' "$1" 2> /dev/null) || return 0
    [ -n "$transcript" ] && [ -f "$transcript" ] || return 0
    tail -c 262144 "$transcript" | tail -n 100 > "$1.transcript"
}

# Claude notifies an agent at work that a command in the background ended by a line in the agent's transcript, and no
# hook reports it. The notices ride along with the hook, each with the end of its summary, where the exit code stands.
add_background_ends() {
    local ends
    grep -F '<task-notification>' "$1.transcript" > "$1.notices" 2> /dev/null || return 0
    ends=$(jq -cR 'fromjson? // empty | .attachment? | select(.type? == "queued_command") | .prompt | strings
        | capture("<tool-use-id>(?<call>[^<]+)</tool-use-id>.*?<status>(?<status>[^<]*)</status>.*?<summary>(?<summary>[^<]*)"; "p")
        | "<task-notification><tool-use-id>\(.call)</tool-use-id><status>\(.status)</status>"
            + "<summary>\(.summary[-200:])</summary></task-notification>"' "$1.notices" 2> /dev/null | jq -cs .) || return 0
    add_list journal_background_ends "$ends" "$1"
}

# What such a command printed stands in a file the notice names. Its end rides along with the hook, once for each command,
# read from the notices in the prompt and in the transcript.
add_background_outputs() {
    local call file sent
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
    jq -e 'length > 0' "$1.outputs" > /dev/null || return 0
    jq --slurpfile outputs "$1.outputs" '. + {journal_background_outputs: $outputs[0]}' "$1" > "$1.printed" &&
        mv "$1.printed" "$1"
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
    grep -F '"is_error":true' "$1.transcript" > "$1.errors" 2> /dev/null || return 0
    calls=$(jq -cR 'fromjson? // empty | .message?.content? | arrays | .[]
        | select(.type? == "tool_result" and .is_error? == true)
        | select([.content | strings, (arrays | .[].text?)] | map(strings) | join("") | startswith("Exit code") | not)
        | .tool_use_id | strings' "$1.errors" 2> /dev/null | jq -cs .) || return 0
    add_list journal_refused_calls "$calls" "$1"
}
