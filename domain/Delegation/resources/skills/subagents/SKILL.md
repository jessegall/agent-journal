---
name: Subagents
description: "Read before you start a subagent: how to hand work to a subagent, and which model it gets."
required: false
---

Hand a job to a subagent with `agents_dispatch` when it can be handed off whole and you can go on without it. You never
have to: do a few steps yourself, and ask the user first when the job needs an answer.

**Do you hand out tasks? Give a subagent a bunch at once**, not one after another: tasks that belong together, in one
call of `tasks_assign_many`. It then goes from one to the next without waiting for you. Say in `work` that it tests them
together per 3 to 5, and reports once per batch.

- Choose the `profile` in `profiles_index`: one with `onlyReads` for research and reviews, one that writes for changes. A
  reader works in your folder at once and can change nothing there; what it needs for a moment goes in its `$TMPDIR`. A
  writer works in a copy of the project on its own branch. The copy stays between its turns.
- Is its work merged? The journal cleans it up by itself a while after you read its report, with its copy and its branch.
  `agents_clean_up` does it at once, and names what keeps it: commit and merge that, or give the loose files that may be
  lost. Keep one you need again with `isKept` in `agents_update`.
- Start several at the same moment with `agents_dispatch_many`: up to 20 `jobs`, each with its own `role` and `work`. Give
  what they share, such as the `profile` and the `model`, once beside them. One that is refused stops none of the others.
- The subagent knows only the `work` you write: what to do, where to look and what to send back.
- It finds, reads and changes your documents, notes, books, plans and skills as its own, and never deletes them. Name the
  ones it needs. Your memories stay yours, and a task it gets from you.
- Give the job a `requestKey`, such as `route-review`. The same key gives the same subagent back; new work gets a new one.
- Is the job a task? Name it as `task`, and the subagent gets it.
- To give a subagent a separate copy on a connected machine, give its name in `machine`. Find your machines with
  `machines_index` or use `any` to take an available place. It uses your current project unless you give another
  project your user owns in `project`. Give a `commit` to start the copy at a particular revision.
- Say in `role` what it is there for, such as "Route reviewer". For a subagent of your own driver, its description becomes
  its role. The journal gives each a name of its own.
- Its answer comes in your shared inbox: a message, or for a long one a line that names its report. Read that one with
  `documents_read`. Correct or add to the work in the inbox, and check the answer before you pass it on.

## The model of a subagent

Choose a model for every subagent you start: the least expensive one that does this job reliably. Running it on your own
model without thinking is not a choice.

- A small, fast model finds, reads, counts and makes a change that is spelled out.
- A model in the middle builds and repairs what is described, and writes tests.
- The strongest model designs, reviews risky work and finds a cause nobody understands yet.

A profile says what a subagent does, and any profile runs on any model and effort. Name the `model` in
`agents_dispatch`; what you leave out is the profile's default. Name the
`provider` too when more than one runs the model. For a subagent of your own driver, name the model in the
call too, also when it is the same as yours.
