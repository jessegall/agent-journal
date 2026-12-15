# The rows of the conversations running in a folder, from their keys, programs and start times.
# Argument: $started, the line of a row, with a :time mark for when the conversation started.
[.[] | . as $chat | {key, label: .program, line: ($started | sub(":time"; $chat.started))}]
