---
position: 600
subject: Memories
---
# How agents remember

Agents remember important things between conversations. You can read and change their memories.

## Why it needs them

An agent can only keep so much of a conversation in mind. When it is full, the conversation is summarised and the agent continues from the summary. Memories are kept in full.

## Importance

A memory has an importance from 0 to 9. The most important ones come first. Each time the conversation is summarised, the importance of every memory goes down by one. At 0 the memory has **Expired**, and the agent forgets it.

Before that happens, the agent is asked to review its memories, so it keeps what still matters. You choose [when it is asked](setting:memory.review_marks).

## Permanent

A permanent memory is never forgotten. Say "remember this" in a chat, and the agent keeps it that way.

## Change one

Open it under [Memories](page:memories.index). You can correct it, make it permanent or delete it.
