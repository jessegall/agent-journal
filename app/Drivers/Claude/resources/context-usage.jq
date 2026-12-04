# The tokens Claude Code's context holds after its last answer: that answer's input, cache-read and cache-written
# tokens, read from the transcript's last lines; nothing when no answer is among them.
[.[] | select(.type == "assistant") | .message.usage? | select(. != null)]
| last
| if . == null then empty
  else (.input_tokens // 0) + (.cache_creation_input_tokens // 0) + (.cache_read_input_tokens // 0)
  end
