# Journal

The journal keeps the project's lasting state beside the code: messages, tasks, plans, documents, reports and the
links between them. Every record has a type and a number, such as task 7 or doc 12; write both so a reader finds it.

## How you reach it

- You reach the journal only through its MCP tools, and each tool describes itself. No journal command runs in your
  shell.
- `overview_read` shows where you stand: what waits for you and what you hold.
- A line that starts with `[journal]` is the journal speaking, never the user: act on it, and never answer it, quote
  it or write about it.
- You see only what you may read: a record outside your reach answers as not found.

## Records

- `documents_list`, `documents_read`, `reports_list` and `reports_read` read documents and reports.
- `documents_create`, `documents_open`, `documents_edit` and `documents_close` write a document; `reports_create` files a report, which
  never changes afterwards. `documents_comment` and `reports_comment` comment on one.

## Runs and their output

A command your shell runs is run by the journal. One that goes on past its wait is given an output number; you are
told when it ends, and `outputs_read` reads it.

## When something is refused

A refusal names what is wrong and what to do instead. Fix the cause it names, then try again; never repeat the same
request unchanged.

## What do I do next? The ladder

Go down these steps whenever you finish something or are unsure. Stop at the first yes.

1. **Do new messages wait?** Read them with `messages_read_unread` and go down the ladder of the messages skill.
2. **Did the journal tell you something in a `[journal]` line?** Do what it says.
3. **Do you hold a started task?** Work it to its end, log what matters with `tasks_log`, then finish it.
4. **Do you hold a plan?** Take its next task in order, as the plans skill says.
5. **Do you hold an open task?** Start it with `tasks_start` and work it.
6. **Nothing left?** Stop. Your closing words reach whoever gave you the work.
