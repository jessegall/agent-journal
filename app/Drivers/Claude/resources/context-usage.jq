# What the last lines of Claude's transcript tell of its conversation; nothing when no answer is among them.
#   tokens: what the context holds after the last answer since it was compacted: its input, cache-read and cache-written
#           tokens. At how many it is full the status line tells, or the size a headless one was started with.
#   compacted: whether it was compacted and gave no answer since, so nobody knows yet what the context holds.
#   scheduled: the ids of prompts Claude Code sent itself on a schedule, such as a cron job, which nobody typed.
#   model:  the model that wrote the last answer.
#   texts:  what the last answer says so far, each text with its id and how many milliseconds ago it was written, as Claude
#           itself reports a text only once the whole answer ends, which is after its first tools.
#   interrupted: yes once a person's Escape or Ctrl+C is the last of the conversation, else no. No hook says so.
#   shownMessages: the ids of the messages of the journal a hook gave the agent: Claude writes the words of a hook down only
#           when the agent got them.
def said: .message.content | if type == "string" then . else [.[]? | select(.type == "text") | .text] | join("") end;
def age: .timestamp? // ""
    | try ((now - (sub("\\.[0-9]+Z$"; "Z") | fromdateiso8601)) * 1000
        - ((capture("\\.(?<part>[0-9]{3})[0-9]*Z$").part | tonumber) // 0) | ceil) catch null;
[.[] | select(.type == "assistant" and (.isSidechain | not))] as $answers
| (map(.type == "system" and .subtype == "compact_boundary") | rindex(true) // -1) as $compacted
| ([.[$compacted + 1:][] | select(.type == "assistant" and (.isSidechain | not)) | .message.usage? | select(. != null)]
    | last) as $usage
| ($answers | last | .message.id) as $id
| ([$answers[] | .message.model | strings | select(startswith("<") | not)] | last) as $model
| [$answers[]
    | select($id != null and .message.id == $id)
    | .uuid as $uuid
    | age as $age
    | .message.content
    | arrays[]
    | select(.type == "text")
    | {id: $uuid, text: .text} + (if $age == null then {} else {millisecondsAgo: $age} end)] as $texts
| [.[] | select(.type == "user" and .turnOrigin == "scheduled") | .promptId | strings] as $scheduled
| [.[] | .attachment? | select(.type? == "hook_additional_context") | .content | .. | strings
    | scan("\\[inbox=[0-9a-z]{26}, message=([0-9a-z]{26})")[0]] as $shown
| ([.[] | select((.type == "user" or .type == "assistant") and (.isSidechain | not) and (.isMeta | not))
        | select((.type == "user" and (said | test("^<(command-|local-command)"))) | not)] | last) as $spoken
| (if $spoken == null then null
    elif $spoken.type == "user" and ($spoken | said | startswith("[Request interrupted by user")) then "yes"
    else "no" end) as $interrupted
| {
    tokens: (if $usage == null then null
        else ($usage.input_tokens // 0) + ($usage.cache_creation_input_tokens // 0) + ($usage.cache_read_input_tokens // 0)
        end),
    compacted: (if $usage == null and $compacted >= 0 then true else null end),
    model: $model,
    texts: (if $texts == [] then null else $texts end),
    scheduled: (if $scheduled == [] then null else $scheduled end),
    shownMessages: (if $shown == [] then null else ($shown | unique) end),
    interrupted: $interrupted
}
| with_entries(select(.value != null))
| select(. != {})
