# The tokens Codex's context holds and the model's window, from the last token count among the rollout's last lines:
# its last turn's total, never the session's running total; nothing when no count is among them.
[.[] | select(.type == "event_msg" and .payload.type? == "token_count") | .payload.info | select(. != null)]
| last
| if . == null or .last_token_usage.total_tokens == null then empty
  else {tokens: .last_token_usage.total_tokens, window: .model_context_window}
  end
