# Claude Code writes one JSONL transcript for each conversation under projects.
find_transcript() {
    ls -t "$1"/projects/*/*.jsonl 2>/dev/null | head -n 1
}

TEXT_SELECTION='select(.type == "assistant") | .message.content[]? | select(.type == "text") | .text'
