# What Codex reported last among the rollout's last lines: the tokens its context holds (its last turn's total, never the
# session's running total) with the model's window, and the limits of the subscription with its name; nothing when no
# count is among them.
[.[] | select(.type == "event_msg" and .payload.type? == "token_count") | .payload] as $counts
| ([$counts[].info | select(. != null)] | last) as $usage
| ([$counts[].rate_limits | select(. != null)] | last) as $limits
| if $usage.last_token_usage.total_tokens == null then empty
  else {
      tokens: $usage.last_token_usage.total_tokens,
      window: $usage.model_context_window,
      subscription: $limits.plan_type,
      limits: [
          $limits.primary, $limits.secondary
          | select(. != null and .resets_at != null)
          | {window_minutes, used_percent, resets_at}
      ]
  } end
