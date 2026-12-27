---
name: Documents
description: "Read before you write or change a document: revisions, whose it is, sharing and diagrams."
required: false
---

- Before you work on a subject, look for a document about it with `search` and read it. Read a document someone names
  before you answer. Ask `documents_read` for the `chapters` first when it is long.
- A list and the search give your own documents, those of your subagents, those of the agent that started you and what a
  user wrote. Found nothing? Look with `owner` set to `all` before you write a new one.
- Another agent needs a document, note, plan or task of yours? Share it with `records_share`: with that agent, or with
  `project` for all of your project. They read it and can comment on it, and it stays yours. `records_unshare` ends it.
- You change your own documents, those of your subagents, of the agent that started you and of your user, and you delete
  the same but never one of the agent that started you. Something wrong in one of another agent? Comment on it, or ask
  that agent to change it or to hand it over.
- Somebody else goes on with it? `records_hand_over` gives a document, note or plan away, a plan with its open tasks.
  A task goes with `tasks_assign`.
- Write guidance that will be revised with `documents_create`. When a document covers it already, revise that one.
- Steps that follow each other are easier to see than to read: write a fenced code named `diagram`, one arrow to a line,
  such as `In stock? -no-> Order it`. A Mermaid flowchart of steps and arrows is drawn too, but not its groups. Both work
  in a message as well.
- A next version of a document is a revision of it, never a new document. Every `documents_update` that changes the text
  is a revision of its own, and the journal keeps the earlier ones. The scope `revisions` of `documents_read` lists them;
  name one as `revision` to read it.
