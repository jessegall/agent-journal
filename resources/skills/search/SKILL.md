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

## How

- Give two or three words that stand next to each other in the text, never a whole sentence. Capitals do not matter.
- **Messages**: the type `inbox` with the attribute `messages.body`. For one chat give its `record`, such as
  `inbox:01J...`.
- **One kind of record**: its `type`, such as `task`, `document` or `memory`.
- **Records of others**: your own, those of your subagents and what a user wrote are found by themselves. For the rest set
  `whose` to `all`.
- Each result names its record and the lines that hold the words. A chat gives `messages`, how many of its messages hold
  them, and the newest of those with the id (`message`), number (`part`), writer (`from`) and time (`at`). Look further in
  one record with `record`, or read it whole with its own tool.
- **Nothing found?** Another word, or only the start of it. **Too much?** Name a type or a record.

## Never

- Never read the database or the files of the journal with your shell to find something. `search` shows what you may see,
  and finds it sooner.
- `search` does not look in the files of a project: use your shell for those.
