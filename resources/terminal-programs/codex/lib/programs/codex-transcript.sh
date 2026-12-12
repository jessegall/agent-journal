# Codex writes rollouts to a date directory in its private home. A final answer is handled by the Stop hook.
find_transcript() {
    ls -t "$1"/sessions/*/*/*/rollout-*.jsonl 2>/dev/null | head -n 1
}

TEXT_SELECTION='select(.type == "response_item") | .payload
    | select(.type == "message" and .role == "assistant" and .phase == "commentary")
    | .content[]? | select(.type == "output_text") | .text'
