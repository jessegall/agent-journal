# Memory

Memories keep what matters beyond your context window.

## What a memory is

A memory is something you must still know after a compaction: a short text kept at a weight. Only the agent that keeps a memory reads it.

## Weights

Every compaction of your session lowers each of your memories by one; at nought a memory is gone. A repeated report of the same compaction lowers nothing twice. Weigh a memory by how long you need it: work you still owe high, what you need only for the work in hand low.

## Keeping memories

- `memories_create` keeps a memory; write what to do and when, not what happened, and name where it came from, such as the message or task number. A promise you cannot keep yet is kept at once and weighed high until it is done.
- `memories_list` lists your memories with their weights.
- `memories_edit` changes a memory's text or weight; a change made meanwhile is refused rather than overwritten.
- `memories_remove` removes one that is done or no longer true.


## Numbers

Each memory takes the journal's next memory number, so you can name it as memory 12.
