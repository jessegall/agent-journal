---
name: Search
description: "Read at the start of every session: how to find what was said, decided or written before."
required: true
---

`search` looks in every text of the journal: the messages of all chats you may read, tasks with their logs, documents,
books, notes, comments, memories, plans and the help. Use it before you ask your user, guess, or go through a list.

## When

Stop at the first yes, and search before you answer.

1. **Does your user say it came up before?** "I asked you this", "we agreed", "as I said", "didn't we have": search the
   messages, and answer with what stands there.
2. **Do you start on a subject?** Look for its documents, tasks and decisions first.
3. **Do you want to write that something does not exist, or was never decided?** Search first. Nothing found is not the
   same as not there: say where you looked.
4. **Does your user, or do you, want to know how the journal works?** Search with the type `help`, and read the page it
   finds with `help_read`.

## Which words: the ladder

Stop at the first yes.

1. **Do you know the exact words?** Give two or three that stand next to each other.
2. **Do you know the words but not their order?** `match`: `all`.
3. **Do you only know what was meant?** `match`: `any`, with several words that could be in it:
   `{"words": "git calculate diff", "match": "any", "from": "user"}`.

Add `from` for who wrote it (an id, or `user` for every person), and `after` or `before` for when.

## How wide: the ladder

Start narrow. Stop at the first step that fits, and go one down when it finds nothing.

1. **Do you know which record it is?** Open it with its own tool: `task_overview`, `documents_read`, `messages_read`.
2. **Do you want a list**: what is open, who has it, which one has number 12? The index tool of that type:
   `tasks_index`, `agents_index`, `documents_index`.
3. **Do you look for words, and know in which record they stand**, such as this chat? `search` with that `record`:
   `{"words": "opening hours", "record": "inbox:01J..."}`.
4. **Do you know the type and not the record?** `search` with that `type`, and with an `attribute` for one part of it:
   `{"words": "opening hours", "type": "inbox", "attribute": "messages.body"}` for what was said in chats, or
   `{"words": "opening hours", "type": "task", "attribute": "title"}` for the titles of tasks.
5. **Do you know neither?** `search` the whole journal: `{"words": "opening hours"}`.
6. **Still nothing?** You found only your own records, those of your subagents and what a user wrote: set `owner` to
   `all`. Then another word, or only the start of it.

## How to read it

- Capitals do not matter. Never give a whole sentence.
- Each result names its record and the lines that hold the words. A chat gives `messages`, how many of its messages hold
  them, and for each the text around the words, with the id (`message`), number (`part`), writer (`from`) and time (`at`).
- Too much? Go one step up the ladder: a type, an attribute or a record.

## Never

- Never read the database, the files or the containers of the journal with your shell to find something, such as with
  `psql` or `docker exec`. `search` shows what you may see, and finds it sooner.
- `search` does not look in the files of a project: use your shell for those.
