# One item of the sessions screen from the entries at the end of a Claude Code transcript: its short id, and its title or
# else its last prompt on one line. Takes the session id as $key and when it last changed as $changed.
def last_of($type; $field): [.[] | select(.type == $type) | .[$field] | strings | select(. != "")] | last;

{
    key: $key,
    id: $key[0:8],
    changed: $changed,
    title: (last_of("ai-title"; "aiTitle") // last_of("last-prompt"; "lastPrompt") // "" | gsub("\\s+"; " ") | .[0:100])
}
