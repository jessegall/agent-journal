#!/usr/bin/env bash
# Replay the sanitized Claude hooks in a normal journal-started turn.
set -euo pipefail

fail() {
    printf 'Scenario replay: %s\n' "$1" >&2
    exit 1
}

read_reply_json() {
    if [[ -z "$1" ]]; then
        printf '{}'
        return
    fi
    printf '%s' "$1"
}

send_hook() {
    local recording=$1 changes=$2 payload moment
    payload=$(jq -ce --arg name "$recording" --arg session "$session" --arg turn "$turn" \
        --arg folder "$PWD" --arg model "$model" --arg effort "$effort" --arg transcript "$transcript" \
        --argjson changes "$changes" '
        .recordings[$name] | select(type == "object")
        | .session_id = $session | .cwd = $folder | .transcript_path = $transcript
        | .model = $model | .effort.level = $effort
        | if has("prompt_id") then .prompt_id = $turn else . end
        | . + $changes
    ' "$fixtures")
    moment=$(jq -r '.hook_event_name' <<< "$payload")
    journal-hook "$protocol" "$moment" <<< "$payload"
}

send_rpc() {
    local method=$1 parameters=$2 id=$3 body
    body=$(jq -cn --arg method "$method" --arg id "$id" --argjson parameters "$parameters" \
        '{jsonrpc:"2.0",id:$id,method:$method,params:$parameters}')

    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:?}" | curl -q --config - \
        --silent --show-error --fail --max-time 60 --connect-timeout 10 --max-redirs 0 \
        --header 'Content-Type: application/json' --header 'Accept: application/json' \
        --data-binary "$body" "$origin/agent/mcp/v1"
}

call_tool() {
    local name=$1 arguments=$2 step=$3 parameters result
    parameters=$(jq -cn --arg name "$name" --argjson given "$arguments" --arg key "$turn-$step" \
        '{name:$name,arguments:($given+{request_key:$key})}')
    result=$(send_rpc tools/call "$parameters" "$step")
    jq -ce '.result | select(.isError == false) | .structuredContent | select(.status == "ok")' \
        <<< "$result" || fail "$name did not complete"
}

load_skills() {
    local file skill changes use_id
    for file in "$skills"/*/SKILL.md; do
        [[ -f "$file" ]] || continue
        skill=${file%/SKILL.md}
        skill=${skill##*/}
        use_id="$turn-skill-$skill"
        changes=$(jq -cn --arg skill "$skill" --arg id "$use_id" \
            '{tool_input:{skill:$skill},tool_use_id:$id}')
        send_hook 'skill load' "$changes" >/dev/null
        cat -- "$file" >/dev/null
        changes=$(jq -c --arg skill "$skill" '. + {tool_response:{success:true, commandName:$skill}}' <<< "$changes")
        send_hook 'skill loaded' "$changes" >/dev/null
    done
}

verify_native_command() {
    local changes permission text finished
    changes=$(jq -cn --arg command "$native_line" --arg id "$turn-shell" \
        '{tool_input:{command:$command,description:"Replay a sample command"},tool_use_id:$id}')
    permission=$(send_hook 'shell command' "$changes")
    jq -e --arg line "$native_line" '
        (.hookSpecificOutput.permissionDecision != "deny")
        and ((.hookSpecificOutput.updatedInput.command // $line) == $line)
    ' <<< "$(read_reply_json "$permission")" >/dev/null || fail 'the native shell hook refused or rewrote the sample'
    text=$(pwd)
    finished=$(jq -c --arg text "$text" '. + {tool_response:{
        stdout:$text,stderr:"",interrupted:false,isImage:false,noOutputExpected:false
    }}' <<< "$changes")
    send_hook 'tool finished' "$finished" >/dev/null
}

verify_watched_process() {
    local arguments started number reply reading attempt
    arguments=$(jq -cn --arg command "$sample_line" \
        '{command:$command,name:"Scenario output check",group:"tool"}')
    started=$(call_tool start_process "$arguments" start)
    number=$(jq -er '.output | select(type == "number" and . > 0)' <<< "$started")
    arguments=$(jq -cn --argjson number "$number" '{output:$number,stream:"stdout",lines:20}')

    for ((attempt = 1; attempt <= 40; ++attempt)); do
        reading=$(call_tool outputs_read "$arguments" "output-$attempt")
        reply=$(jq -er '.tail.text' <<< "$reading")
        if [[ "$reply" == *"$sample"* ]]; then
            return
        fi

        sleep 0.25
    done

    fail "output $number did not show the scenario text"
}

collect_closing_words() {
    local unread tag reply
    unread=$(call_tool messages_read_unread '{}' unread)
    tag=$(jq -r '
        .messages.messages | map(select(.senderType == "user")) | last
        | if . == null then "" else "[reply:\(.inboxId):\(.number)] " end
    ' <<< "$unread")
    reply="Scenario complete on $model ($effort)."
    printf '%s%s' "$tag" "$reply"
}

finish_turn() {
    local words changes reply
    words=$(collect_closing_words)
    changes=$(jq -cn --arg words "$words" '{last_assistant_message:$words}')
    reply=$(send_hook stop "$changes")
    if jq -e '.decision == "block"' <<< "$(read_reply_json "$reply")" >/dev/null; then
        changes=$(jq -c '.stop_hook_active = true' <<< "$changes")
        reply=$(send_hook stop "$changes")
        jq -e '.decision != "block"' <<< "$(read_reply_json "$reply")" >/dev/null || fail 'the turn stop was refused'
    fi
    printf '%s\n' "$words"
}

call_one_tool() {
    local tool_name=$1 arguments=$2 parameters
    parameters=$(jq -cn --arg name "$tool_name" --argjson given "$arguments"         '{name:$name,arguments:$given}')
    send_rpc tools/call "$parameters" scenario-tool
}

main() {
    origin=$(head -n 1 "${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}")

    if [[ "$1" == --tool ]]; then
        call_one_tool "$2" "$3"
        return
    fi

    session=$1 model=$2 effort=$3 source=$4 prompt=$5
    fixtures=${JOURNAL_SCENARIO_FIXTURES:-/etc/journal/scenario-hooks.json}
    skills=${JOURNAL_SCENARIO_SKILLS:-/home/agent/.scenario/skills}
    protocol=$(jq -er '.protocol' "$fixtures")
    native_line='pwd'
    sample='journal-scenario-output'
    sample_line="/bin/echo $sample"

    local turn_file transcript_path changes prompt_reply
    turn_file="${TMPDIR:-/tmp}/journal-scenario-turn"
    if [[ ! -s "$turn_file" ]]; then
        cat /proc/sys/kernel/random/uuid > "$turn_file"
    fi
    turn=$(< "$turn_file")
    transcript_path="${TMPDIR:-/tmp}/$session.jsonl"
    transcript=$transcript_path

    changes=$(jq -cn --arg source "$source" '{source:$source}')
    send_hook 'session start' "$changes" >/dev/null
    changes=$(jq -cn --arg prompt "$prompt" '{prompt:$prompt}')
    prompt_reply=$(send_hook prompt "$changes")
    jq -e '.decision != "block"' <<< "$(read_reply_json "$prompt_reply")" >/dev/null || fail 'the prompt was refused'

    load_skills
    verify_native_command
    verify_watched_process
    finish_turn
    send_hook 'session end' '{}' >/dev/null
}

main "$@"
