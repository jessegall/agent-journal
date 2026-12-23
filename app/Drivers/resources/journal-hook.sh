#!/bin/sh
# Relays one hook of the agent's driver to the journal and plays back its reply: what to print and the exit code.
#   journal-hook <hook protocol> <moment>   (the hook's JSON on standard input, JOURNAL_TOKEN in the environment)
set -eu

# Adds what a driver's context reader found to the hook: a number of tokens, or the tokens with the context's window,
# the limits of the subscription, what the agent wrote and the prompts the driver sent itself on a schedule.
CONTEXT_MERGE='if ($usage | type) == "object"
    then . + ({
        journal_context_tokens: $usage.tokens,
        journal_context_window: $usage.window,
        journal_subscription: $usage.subscription,
        journal_usage_limits: $usage.limits,
        journal_texts: $usage.texts,
        journal_scheduled_prompts: $usage.scheduled
    } | with_entries(select(.value)))
    else . + {journal_context_tokens: $usage} end'

# A panic is what the agent of the journal's own checkout starts with journal panic "<why>" when the journal locks it
# out: for this many of its tool uses nothing the journal answers holds it.
PANIC_TOOL_USES=10
IN_PANIC=no

# How many seconds a hook waits for a journal that is starting, such as after an update.
START_SECONDS=${JOURNAL_START_SECONDS:-40}

# The files in which a project declares its commands, and the most bytes read of each.
MANIFESTS='composer.json package.json Makefile justfile pyproject.toml Cargo.toml'
MANIFEST_BYTES=65536

# The most bytes sent of what a command in the background printed, from its end.
OUTPUT_BYTES=32768

main() {
    local protocol hook_type failure limit origin folder status code
    protocol=$1
    hook_type=$2
    failure=$(choose_failure_code "$hook_type")
    limit=$(choose_reply_limit "$hook_type")
    command -v jq > /dev/null 2>&1 || fail "jq is missing, so the hook cannot be relayed" "$failure"
    folder=$(mktemp -d)
    trap 'rm -rf "$folder"' EXIT
    cat > "$folder/payload"
    follow_panic "$hook_type" "$folder/payload"
    if [ "$IN_PANIC" = yes ]; then
        failure=0
        limit=10
    fi
    if [ "$hook_type" = MessageDisplay ]; then
        relay_shown_text "$folder"
        exit 0
    fi
    if is_settings_command "$hook_type" "$folder/payload"; then
        open_settings "$protocol"
        exit 0
    fi
    origin=$(read_origin) || fail "the journal's address is not set" "$failure"
    start_file_scan "$hook_type" "$folder/payload"
    add_context_usage "$folder/payload"
    keep_transcript_end "$folder/payload"
    add_background_ends "$folder/payload"
    add_background_outputs "$folder/payload"
    add_refused_calls "$folder/payload"
    add_known_window "$folder/payload"
    add_reported_window "$folder/payload"
    add_branch "$folder/payload"
    add_manifests "$folder/payload"
    keep_session "$folder/payload"
    ! is_journal_tool "$folder/payload" || failure=0
    status=$(relay_until_answered "$origin" "$protocol" "$folder" "$limit") || explain_curl_exit "$?" "$failure"
    # A closed session stays closed, also in a panic and for the journal's own tools.
    [ "$status" != 401 ] || failure=$(choose_failure_code "$hook_type")
    verify_status "$status" "$failure"
    keep_sent_outputs "$folder/payload"
    code=$(read_exit_code "$folder/reply") || fail "the journal's reply was unreadable" "$failure"
    [ "$code" != 0 ] || follow_shell_changes "$hook_type" "$folder/payload" "$folder/reply"
    play_reply "$folder/reply" "$code"
}

# Starts the panic the agent asks for, or counts the tool use of the one that runs. Each use is a line of its own, so
# tools used at the same moment are all counted.
follow_panic() {
    local session panic reason
    is_journal_checkout || return 0
    jq -e '(.agent_id // "") == ""' "$2" > /dev/null 2>&1 || return 0
    session=$(jq -r '.session_id // "" | gsub("[^A-Za-z0-9_-]"; "")' "$2" 2> /dev/null) || return 0
    [ -n "$session" ] || return 0
    panic="$(dirname "$JOURNAL_ORIGIN_FILE")/panics/$session"
    if [ "$1" = PreToolUse ] && reason=$(read_panic_reason "$2"); then
        mkdir -p "$(dirname "$panic")" && : > "$panic" || return 0
        IN_PANIC=yes
        jq --arg reason "$reason" '. + {journal_panic: $reason}' "$2" > "$2.panic" && mv "$2.panic" "$2"
        return 0
    fi
    [ -f "$panic" ] || return 0
    [ "$1" != PreToolUse ] || printf 'used\n' >> "$panic"
    if [ "$(wc -l < "$panic")" -le "$PANIC_TOOL_USES" ]; then
        IN_PANIC=yes
    else
        rm -f -- "$panic"
    fi
}

# Whether the agent works on the journal itself, the only place a panic exists.
is_journal_checkout() {
    [ -n "${JOURNAL_ORIGIN_FILE:-}" ] && [ -f "${JOURNAL_PROJECT_ROOT:-}/app/Drivers/resources/journal-hook.sh" ]
}

# The reason of a shell line that is journal panic "<why>" and nothing else; a longer line starts none.
read_panic_reason() {
    jq -er '.tool_input.command? | strings
        | capture("^\\s*journal panic\\s+(\"(?<double>[^\"`$\\\\\n]+)\"|\u0027(?<single>[^\u0027\n]+)\u0027)\\s*$")
        | .double // .single' "$1" 2> /dev/null
}

# Passes on the next lines of what the agent writes. The driver holds them back until this ends, so it takes three
# seconds at most, and lines the journal did not get only fail to show there. What a subagent writes is not the agent's.
relay_shown_text() {
    local origin
    jq -e '.agent_id | not' "$1/payload" > /dev/null 2>&1 || return 0
    origin=$(read_origin) || return 0
    jq '{textId: .message_id, index: .index, words: .delta}' "$1/payload" > "$1/shown" 2> /dev/null || return 0
    send_shown_text "$origin" "$1/shown" || :
}

# Sends a piece of text to the journal, failing when it does not arrive: send_shown_text <origin> <file>
send_shown_text() {
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent --max-time 3 \
        --connect-timeout 1 --max-redirs 0 --header 'Content-Type: application/json' --data-binary "@$2" \
        --fail --output /dev/null "$1/run-texts"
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

# Whether the user typed /journal, which opens the settings and never reaches the model.
is_settings_command() {
    [ "$1" = UserPromptSubmit ] || return 1
    jq -e '(.prompt // "") | gsub("^\\s+|\\s+$"; "") == "/journal"' "$2" > /dev/null 2>&1
}

# Blocks the prompt, and shows the settings through the terminal display or the journal's tmux; elsewhere it says how
# to open them.
open_settings() {
    local reason bundle
    bundle=${JOURNAL_BUNDLE:-/usr/local/share/journal}
    . "$bundle/lib/texts.sh"
    JOURNAL_TEXTS=$bundle/texts.tsv
    if reason=$(request_display_settings); then
        :
    elif [ -n "${JOURNAL_SWITCH_SOCKET:-}" ] && tmux -S "$JOURNAL_SWITCH_SOCKET" select-window -t settings 2> /dev/null; then
        reason=$(print_text hook.settings_open key "${JOURNAL_SWITCH_KEY:-F12}")
    elif [ -z "${JOURNAL_SWITCH_KEY:-}" ]; then
        reason=$(print_text hook.settings_start driver "$1")
    elif [ "$JOURNAL_SWITCH_KEY" = off ]; then
        reason=$(print_text hook.settings_other_terminal)
    else
        reason=$(print_text hook.settings_key key "$JOURNAL_SWITCH_KEY")
    fi
    jq -n --arg reason "$reason" '{decision: "block", reason: $reason}'
}

# Leaves the request the terminal display's key loop reads and prints the line that says so; it fails where no display
# runs.
request_display_settings() {
    local bundle JOURNAL_TEXTS
    [ -n "${JOURNAL_DISPLAY_FOLDER:-}" ] && [ -d "$JOURNAL_DISPLAY_FOLDER" ] || return 1
    bundle=${JOURNAL_BUNDLE:-$(dirname "$0")}
    [ -f "$bundle/lib/texts.sh" ] || return 1
    . "$bundle/lib/texts.sh"
    JOURNAL_TEXTS=$bundle/texts.tsv
    : > "$JOURNAL_DISPLAY_FOLDER/open-settings"
    print_text hook.settings_opening
}

# Drivers run a tool unless its hook ends 2; elsewhere 2 would block a stop, so other moments fail with 1.
choose_failure_code() {
    case "$1" in
        PreToolUse) printf '2\n' ;;
        *) printf '1\n' ;;
    esac
}

# A tool waits on its hook, so it is given a minute; the rest stay under the drivers' own limit of 600 seconds.
choose_reply_limit() {
    case "$1" in
        PreToolUse) printf '60\n' ;;
        *) printf '590\n' ;;
    esac
}

# The journal's address comes from a file the image or launcher writes, never from the agent's environment.
read_origin() {
    local file
    file=${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}
    [ -s "$file" ] || return 1
    head -n 1 "$file"
}

# The tokens the agent's context holds, and its window when the reader finds one, read by the driver's own reader from
# the transcript's last 100 lines, ride along with the hook; without a reader or a transcript nothing is added.
add_context_usage() {
    local reader transcript tokens
    reader=${JOURNAL_CONTEXT_USAGE_READER:-/etc/journal/context-usage.jq}
    [ -f "$reader" ] || return 0
    transcript=$(jq -r '.transcript_path // empty' "$1" 2> /dev/null) || return 0
    [ -n "$transcript" ] && [ -f "$transcript" ] || return 0
    await_tool_line "$1" "$transcript"
    relay_kept_texts "$1" "$transcript" || :
    tokens=$(tail -c 262144 "$transcript" | tail -n 100 | jq -cR 'fromjson? // empty' | jq -s -f "$reader" 2> /dev/null) || return 0
    [ -n "$tokens" ] || return 0
    jq --argjson usage "$tokens" "$CONTEXT_MERGE" "$1" > "$1.measured" && mv "$1.measured" "$1"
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

# Adds a list that holds something to the payload: add_list <key> <list as JSON> <payload>
add_list() {
    [ -n "$2" ] && [ "$2" != '[]' ] || return 0
    jq --arg key "$1" --argjson list "$2" '. + {($key): $list}' "$3" > "$3.listed" && mv "$3.listed" "$3"
}

# Claude writes the line of a tool in its transcript about when it asks for the tool, after what the agent wrote before
# it: half a second is given for that line, so what the agent wrote is not missed. A subagent writes in a transcript of
# its own, and Codex names its tools otherwise there.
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

# The size of the model's context, as the journal learned it from an earlier turn, for a driver that reports it only when
# a turn ends.
add_known_window() {
    [ -n "${JOURNAL_CONTEXT_WINDOW:-}" ] || return 0
    jq --argjson window "$JOURNAL_CONTEXT_WINDOW" \
        '{journal_context_window: $window} + .' "$1" > "$1.sized" && mv "$1.sized" "$1"
}

# A driver that reports its model, its context and its limits elsewhere, such as Claude in its status line, leaves them in a file
# per session.
add_reported_window() {
    local session window
    session=$(jq -r '.session_id // empty' "$1" 2> /dev/null) || return 0
    window="${JOURNAL_CONTEXT_FOLDER:-$HOME/.journal-context}/$session.json"
    [ -n "$session" ] && [ -f "$window" ] || return 0
    jq --slurpfile reported "$window" \
        '. + ($reported[0] | {
                journal_context_percent: .percent,
                journal_context_window: .window,
                journal_model: .model,
                journal_usage_limits: .limits
            }
            | with_entries(select(.value != null)))' "$1" > "$1.windowed" \
        && mv "$1.windowed" "$1"
}

# The Git branch of the folder the agent works in, or the short commit of a copy on none, when a tool may have switched it
# and at the start of a turn. The folder may belong to another user, as in a container.
add_branch() {
    local folder branch
    folder=$(jq -r 'select((.hook_event_name == "PostToolUse" or .hook_event_name == "UserPromptSubmit") and (.agent_id | not))
        | .cwd // empty' "$1" 2> /dev/null) || return 0
    [ -n "$folder" ] && command -v git > /dev/null 2>&1 || return 0
    branch=$(git -c safe.directory='*' -C "$folder" symbolic-ref --quiet --short HEAD 2> /dev/null ||
        git -c safe.directory='*' -C "$folder" rev-parse --short HEAD 2> /dev/null) || return 0
    [ -n "$branch" ] || return 0
    jq --arg branch "$branch" '. + {journal_branch: $branch}' "$1" > "$1.placed" && mv "$1.placed" "$1"
}

# Send manifests from the working folder or Git root at session start. Leave out oversized files.
add_manifests() {
    local folder top name found session_folder
    session_folder='select(.hook_event_name == "SessionStart" and (.agent_id | not)) | .cwd // empty'
    folder=$(jq -r "$session_folder" "$1" 2> /dev/null) || return 0
    [ -n "$folder" ] && [ -d "$folder" ] || return 0
    top=$(git -c safe.directory='*' -C "$folder" rev-parse --show-toplevel 2> /dev/null) || top=$folder
    printf '{}' > "$1.manifests"
    for name in $MANIFESTS; do
        found=$folder/$name
        [ -f "$found" ] || found=$top/$name
        [ -f "$found" ] && [ -r "$found" ] && [ "$(wc -c < "$found")" -le "$MANIFEST_BYTES" ] || continue
        jq --arg name "$name" --rawfile text "$found" '. + {($name): $text}' "$1.manifests" > "$1.manifests.next" &&
            mv "$1.manifests.next" "$1.manifests" || return 0
    done
    jq --slurpfile manifests "$1.manifests" '. + {journal_manifests: $manifests[0]}' "$1" > "$1.declared" &&
        mv "$1.declared" "$1"
}

# A driver that is woken by queueing a line for its conversation, such as Codex, keeps its conversation's id in a file.
keep_session() {
    local session
    [ -n "${JOURNAL_SESSION_FILE:-}" ] || return 0
    session=$(jq -r '.session_id // empty' "$1" 2> /dev/null) || return 0
    [ -n "$session" ] || return 0
    printf '%s\n' "$session" > "$JOURNAL_SESSION_FILE"
}

# After a tool finishes, the working folder is scanned for the files that changed, detached so the hook never waits.
start_file_scan() {
    local scanner working_folder cutoff call
    scanner=${JOURNAL_FILE_SCAN:-/usr/local/bin/journal-file-scan}
    [ "$1" = PostToolUse ] && [ -x "$scanner" ] || return 0
    working_folder=$(jq -r '.cwd // empty' "$2" 2> /dev/null) || return 0
    [ -n "$working_folder" ] && [ -d "$working_folder" ] || return 0
    call=$(jq -r '.tool_use_id // empty' "$2" 2> /dev/null) || call=
    cutoff=$(( $(date +%s) - 30 ))
    nohup "$scanner" "$working_folder" "$cutoff" "$call" > /dev/null 2>&1 &
}

# In a terminal nothing scans the user's own folder: its state is kept before a shell command that may run, and compared once
# it finished, detached so the hook never waits. Nothing is kept for a command the journal's reply names as one that only reads.
#   follow_shell_changes <moment> <payload file> <reply file>
follow_shell_changes() {
    local finder call
    finder=${JOURNAL_BUNDLE:-}/shell-changes.sh
    [ -n "${JOURNAL_BUNDLE:-}" ] && [ -n "${JOURNAL_SERVER_FOLDER:-}" ] && [ -f "$finder" ] || return 0
    jq -e '.tool_name == "Bash"' "$2" > /dev/null 2>&1 || return 0
    case "$1" in
        PreToolUse)
            ! jq -e '.isReadOnly == true' "$3" > /dev/null 2>&1 || return 0
            sh "$finder" before "$2" > /dev/null 2>&1 || :
            ;;
        PostToolUse)
            call=$(jq -r '.tool_use_id // empty' "$2") || return 0
            # In the background goes the command alone: a whole line there would keep the hook's output open until it ends,
            # and a driver throws an answer away whose output does not close.
            if [ -n "$call" ]; then
                nohup sh "$finder" after "$call" > /dev/null 2>&1 &
            fi
            ;;
    esac
}

# The bearer reaches curl on its standard input, so no process listing shows it; -q skips every .curlrc. The call's own
# folder names it, the same each time it is sent again, so the journal answers it once.
relay_hook() {
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent \
        --max-time "$4" --connect-timeout 10 --max-redirs 0 --header 'Content-Type: application/json' \
        --header "Journal-Hook-Key: ${3##*/}" \
        --data-binary "@$3/payload" --output "$3/reply" --write-out '%{http_code}' "$1/hooks/$2"
}

# A journal that starts refuses the connection, or the server before it answers 502, 503 or 504: the hook asks again
# every second until it is there.
relay_until_answered() {
    local status code attempt=0
    while :; do
        code=0
        status=$(relay_hook "$@") || code=$?
        case "$code:$status" in
            7:* | 52:* | 0:502 | 0:503 | 0:504) ;;
            *) break ;;
        esac
        attempt=$((attempt + 1))
        [ "$attempt" -le "$START_SECONDS" ] || break
        sleep 1
    done
    printf '%s' "$status"
    return "$code"
}

# Whether the hook is about one of the journal's own tools, which nothing but the journal's own answer may hold.
is_journal_tool() {
    jq -e '(.tool_name // "") | startswith("mcp__journal__")' "$1" > /dev/null 2>&1
}

explain_curl_exit() {
    case "$1" in
        28) fail "the journal did not answer in time" "$2" ;;
        *) fail "the journal could not be reached (curl exit $1)" "$2" ;;
    esac
}

verify_status() {
    case "$1" in
        200) ;;
        401) fail "this session was closed, taken over, or its folder removed" "$2" ;;
        *) fail "the journal refused the hook with status $1" "$2" ;;
    esac
}

# The reply is one JSON object whose texts, when given, are strings and whose exit code is one a driver knows.
read_exit_code() {
    jq --slurp --exit-status \
        'if length == 1 then .[0] else empty end
            | select((.stdout // "" | type) == "string" and (.stderr // "" | type) == "string")
            | .exitCode | select(. == 0 or . == 1 or . == 2)' \
        "$1" 2> /dev/null
}

play_reply() {
    if [ "$IN_PANIC" = yes ] && [ "$2" -ne 0 ]; then
        exit 0
    fi
    jq --join-output '.stdout // empty' "$1"
    jq --join-output '.stderr // empty' "$1" >&2
    exit "$2"
}

fail() {
    printf 'journal-hook: %s.\n' "$1" >&2
    exit "$2"
}

main "$@"
