---
name: Tasks
description: "Read at the start of every session: how to work on a task, from starting it to completing it."
required: true
---

- The task you started last is your task in focus: your overview shows it whole, and it is the one you log on. A log
  line on another task leaves the focus where it is.
- Work on one task at a time. Start it, log your work with `task_logs_create`, and set it to testing with `tasks_update`
  while you check it. Once you see it work, use `tasks_update` to complete it yourself with an outcome that says what you
  checked.
- If a user or the agent above you must check something first, ask once. Use `tasks_update` to block the task and put the
  question in `waitsFor`. When the check is settled, finish the task.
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
- Block only for what you cannot go on without. For somebody's answer, ask with `requestsAnswer` and put `message:<id>`
  in `waitsFor`.
- An agent you started is still at work? Don't block your task for that: end your turn with it started.
- Built and only to be looked at, also after an install? Set it to testing, not to blocked.
- A task that comes from messages names them: give `tasks_create` their ids in `messages`.
