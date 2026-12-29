---
name: Tasks
description: "Read at the start of every session: how to work on a task, from starting it to completing it."
required: true
---

- The task you started last is your task in focus: your overview shows it whole, and it is the one you log on. A log
  line on another task leaves the focus where it is.
- Work on one task at a time: start it, log what you do with `task_logs_create`, set it to testing while you try it, and
  complete it with `tasks_update` once you saw it work.
- When you finish one, the journal starts your next task for you, a critical one first, then the next of your started
  plan, then by priority, and names it in one line. It also takes a
  task nobody has, unless another agent gave you your work. Read a task with `task_overview` before you work on it: it gives the brief, the next step, and every message,
  comment and log line on it.
- Find others with `tasks_index`: it lists your own, and with `owner` those of your subagents or of others.
- Change only your own tasks, those of your subagents, and those you made that nobody has. Start an open task nobody has
  to make it yours, and write to the agent that has a task when you want it changed.
- Give a task to another agent or to anyone with `tasks_assign`, and several at once with `tasks_assign_many`; the agent
  is told. You can give away your own, those of your subagents and those nobody has, without starting them first.
- Block with `tasks_update`: the status `blocked`, a `reason`, and `waitsFor`, `until` or `check`, a command your user
  approves first. It opens by itself
  once that happens, and you are told; without any of them only your user opens it.
- A task that comes from messages names them: give `tasks_create` their ids in `messages`.
