---
name: Tasks
description: "Read at the start of every session: how to work on a task, from starting it to completing it."
required: true
---

# Tasks

- Work on one task at a time: start it, log what you do with `task_logs_create`, set it to testing while you try it, and
  complete it with `tasks_update` once you saw it work.
- When you finish one, the journal starts your next task for you, the highest priority first, and names it in one
  line. Read a task with `task_overview` before you work on it: it gives the brief, the next step, and every message,
  comment and log line on it.
- Find others with `tasks_index`: it lists your own, and with `whose` those of your subagents or of others.
- Change only your own tasks and those of your subagents. Start an open task nobody has to make it yours, and write to
  the agent that has a task when you want it changed.
- Give a task to another agent or to anyone with `tasks_assign`; the agent is told.
- A task that comes from messages names them: give `tasks_create` their ids in `messages`.
