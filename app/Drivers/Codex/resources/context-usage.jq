# What Codex reported last among the rollout's last lines; nothing when they hold none of it.
#   tokens, window: what its context holds since it was compacted (its last turn's total, never the session's running
#                   total) and the model's window.
#   compacted: whether it was compacted and told no size since.
#   model:  the model of its newest turn.
#   effort: how hard the model of its newest turn thinks.
#   limits, subscription: the limits of the subscription, with its name.
#   texts: what the agent wrote since its last tool or since the user's message, each text with its id and how many
#          milliseconds ago it was written.
#   interrupted: yes when its newest turn was aborted, as a person's Escape or Ctrl+C does, else no.
#   shownMessages: the ids of the messages of the journal a hook gave the agent, which Codex keeps as words of the developer.
def age: .timestamp? // ""
    | try ((now - (sub("\\.[0-9]+Z$"; "Z") | fromdateiso8601)) * 1000
        - ((capture("\\.(?<part>[0-9]{3})[0-9]*Z$").part | tonumber) // 0) | ceil) catch null;
# Patch verification errors have no finish hook. The call itself may stand among the lines that were read before.
def failed_patches:
    reduce (.[] | select(.type == "response_item") | .payload | select(.call_id | type == "string")) as $item
        ({patches: {}, failures: []};
            if $item.type == "custom_tool_call" then
                .patches[$item.call_id] = ($item.name == "apply_patch")
            elif $item.type == "custom_tool_call_output" and .patches[$item.call_id] != false
                and ($item.output | if type == "string" then startswith("apply_patch verification failed: ") else false end)
            then
                .failures += [{toolName: "apply_patch", callId: $item.call_id, output: $item.output}]
            else . end)
    | .failures;
failed_patches as $failures
| [.[] | select(.type == "event_msg" and .payload.type? == "token_count") | .payload] as $counts
| (map(.type == "compacted") | rindex(true) // -1) as $compacted
| ([.[$compacted + 1:][] | select(.type == "event_msg" and .payload.type? == "token_count") | .payload.info
    | select(. != null)] | last | .last_token_usage.total_tokens) as $tokens
| ([$counts[].info | select(. != null)] | last | .model_context_window) as $window
| ([$counts[].rate_limits | select(. != null)] | last) as $limits
| ([.[] | select(.type == "turn_context") | .payload.effort // empty] | last) as $effort
| ([.[] | select(.type == "turn_context") | .payload.model // empty] | last) as $model
| (reduce (.[] | select(.type == "response_item") | .payload + {age: age}) as $item ([];
    if ($item.type | endswith("_output")) or ($item.type == "message" and $item.role == "user") then []
    elif $item.type == "message" and $item.role == "assistant" and $item.id != null
        then . + [{id: $item.id, text: ([$item.content[] | .text // empty] | join(""))}
            + (if $item.age == null then {} else {millisecondsAgo: $item.age} end)]
    else . end)) as $texts
| [.[] | select(.type == "response_item") | .payload | select(.type == "message" and .role == "developer")
    | .content[]?.text? | strings | scan("\\[inbox=[0-9a-z]{26}, message=([0-9a-z]{26})")[0]] as $shown
| ([.[] | select(.type == "event_msg") | .payload.type?
    | select(. == "task_started" or . == "task_complete" or . == "turn_aborted")] | last) as $turn
| (if $tokens == null then (if $compacted >= 0 then {compacted: true} else {} end) else {
      tokens: $tokens,
      window: $window,
      subscription: $limits.plan_type,
      limits: [
          $limits.primary, $limits.secondary
          | select(. != null and .resets_at != null)
          | {window_minutes, used_percent, resets_at}
              + (if $limits.limit_name == null then {} else {model: $limits.limit_name} end)
      ]
  } end)
  + (if $turn == null then {} else {interrupted: (if $turn == "turn_aborted" then "yes" else "no" end)} end)
  + (if $effort == null then {} else {effort: $effort} end)
  + (if $model == null then {} else {model: $model} end)
  + (if $texts == [] then {} else {texts: $texts} end)
  + (if $failures == [] then {} else {toolFailures: $failures} end)
  + (if $shown == [] then {} else {shownMessages: ($shown | unique)} end)
| select(. != {})
