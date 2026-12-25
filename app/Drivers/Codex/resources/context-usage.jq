# What Codex reported last among the rollout's last lines; nothing when they hold none of it.
#   tokens, window: what its context holds since it was compacted (its last turn's total, never the session's running
#                   total) and the model's window.
#   effort: how hard the model of its newest turn thinks.
#   limits, subscription: the limits of the subscription, with its name.
#   texts: what the agent wrote since its last tool or since the user's message, each text with its id and how long ago it
#          was written.
def age: .timestamp? // "" | sub("\\.[0-9]+Z$"; "Z") | try (now - fromdateiso8601 | ceil) catch null;
[.[] | select(.type == "event_msg" and .payload.type? == "token_count") | .payload] as $counts
| (map(.type == "compacted") | rindex(true) // -1) as $compacted
| ([.[$compacted + 1:][] | select(.type == "event_msg" and .payload.type? == "token_count") | .payload.info
    | select(. != null)] | last | .last_token_usage.total_tokens) as $tokens
| ([$counts[].info | select(. != null)] | last | .model_context_window) as $window
| ([$counts[].rate_limits | select(. != null)] | last) as $limits
| ([.[] | select(.type == "turn_context") | .payload.effort // empty] | last) as $effort
| (reduce (.[] | select(.type == "response_item") | .payload + {age: age}) as $item ([];
    if ($item.type | endswith("_output")) or ($item.type == "message" and $item.role == "user") then []
    elif $item.type == "message" and $item.role == "assistant" and $item.id != null
        then . + [{id: $item.id, text: ([$item.content[] | .text // empty] | join(""))}
            + (if $item.age == null then {} else {secondsAgo: $item.age} end)]
    else . end)) as $texts
| (if $tokens == null then {} else {
      tokens: $tokens,
      window: $window,
      subscription: $limits.plan_type,
      limits: [
          $limits.primary, $limits.secondary
          | select(. != null and .resets_at != null)
          | {window_minutes, used_percent, resets_at}
      ]
  } end)
  + (if $effort == null then {} else {effort: $effort} end)
  + (if $texts == [] then {} else {texts: $texts} end)
| select(. != {})
