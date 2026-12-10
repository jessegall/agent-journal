# The tokens Claude's context holds after its last answer (that answer's input, cache-read and cache-written tokens,
# read from the transcript's last lines) with the model's window the driver set in JOURNAL_CONTEXT_WINDOW; nothing
# when no answer is among them.
[.[] | select(.type == "assistant") | .message.usage? | select(. != null)]
| last
| if . == null then empty
  else {tokens: ((.input_tokens // 0) + (.cache_creation_input_tokens // 0) + (.cache_read_input_tokens // 0))}
    + ($ENV.JOURNAL_CONTEXT_WINDOW // "" | if . == "" then {} else {window: tonumber} end)
  end
