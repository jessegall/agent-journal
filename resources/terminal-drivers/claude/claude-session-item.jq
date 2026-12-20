# One row of the earlier sessions screen from the entries at the end of a Claude Code transcript: its title and last
# prompt on one short line. Takes the session id as $key and when it last changed as $changed.
def last_of($type; $field): [.[] | select(.type == $type) | .[$field] | strings] | last;

{
    key: $key,
    changed: $changed,
    title: (last_of("ai-title"; "aiTitle") // $key[0:8]),
    prompt: (last_of("last-prompt"; "lastPrompt") // "" | gsub("\\s+"; " ") | .[0:100])
}
