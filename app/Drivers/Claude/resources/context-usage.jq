# What the last lines of Claude's transcript tell of its conversation; nothing when no answer is among them.
#   tokens: what the context holds after the last answer since it was compacted: its input, cache-read and cache-written
#           tokens. At how many it is full the status line tells, or the size a headless one was started with.
#   scheduled: the ids of prompts Claude Code sent itself on a schedule, such as a cron job, which nobody typed.
#   texts:  what the last answer says so far, each text with its id and how long ago it was written, as Claude itself reports a text only once the whole
#           answer ends, which is after its first tools.
[.[] | select(.type == "assistant" and (.isSidechain | not))] as $answers
| (map(.type == "system" and .subtype == "compact_boundary") | rindex(true) // -1) as $compacted
| ([.[$compacted + 1:][] | select(.type == "assistant" and (.isSidechain | not)) | .message.usage? | select(. != null)]
    | last) as $usage
| ($answers | last | .message.id) as $id
| [$answers[]
    | select($id != null and .message.id == $id)
    | .uuid as $uuid
    | (.timestamp? // "" | sub("\\.[0-9]+Z$"; "Z") | try (now - fromdateiso8601 | ceil) catch null) as $age
    | .message.content
    | arrays[]
    | select(.type == "text")
    | {id: $uuid, text: .text} + (if $age == null then {} else {secondsAgo: $age} end)] as $texts
| [.[] | select(.type == "user" and .turnOrigin == "scheduled") | .promptId | strings] as $scheduled
| {
    tokens: (if $usage == null then null
        else ($usage.input_tokens // 0) + ($usage.cache_creation_input_tokens // 0) + ($usage.cache_read_input_tokens // 0)
        end),
    texts: (if $texts == [] then null else $texts end),
    scheduled: (if $scheduled == [] then null else $scheduled end)
}
| with_entries(select(.value != null))
| select(. != {})
