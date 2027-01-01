---
name: Tasks
description: "Read at the start of every session: how to work on a task, from starting it to completing it."
required: true
---

- The task you started last is your task in focus: your overview shows it whole, and you log on it. Logging on
  another task does not change it.
- Work on one task at a time. Start it, log your work with `task_logs_create`, and set it to testing with `tasks_update`
  while you check it. Once you see it work, complete it yourself with `tasks_update` and an outcome that says what you
  checked.
- If a user or the agent above you must check something first, ask once, and block the task with `tasks_update`, the
  question in `waitsFor`. Finish it once that is settled.
- When you finish a task, the journal starts your next one: a critical one first, then the next of your started plan,
  then by priority, and names it in one line. It also takes an unassigned task, unless another agent gave you your work.
- Read a task with `task_overview` before you work on it: the brief, next step, and every message, comment and log line.
- `tasks_index` lists your own tasks, and with `owner` those of your subagents or others.
- Change only your own tasks, your subagents', and unassigned ones you made. Start an unassigned open task to make it
  yours. To change another agent's task, write to that agent.
- Give a task to an agent or to anyone with `tasks_assign`, several at once with `tasks_assign_many`; the agent is told.
  You can give away your own, your subagents' and unassigned ones, without starting them first.
- Block with `tasks_update`: status `blocked`, a `reason`, and `waitsFor`, `until` or `check`, a command your user
  approves first. It opens by itself once that happens, and you are told. Without any of them only your user opens it.
- Block only for what you cannot go on without. To wait for somebody's answer, ask with `requestsAnswer` and put
  `message:<id>` in `waitsFor`.
- An agent you started is still at work? Don't block your task for that: end your turn with it started.
- Built and only to be looked at, also after an install? Set it to testing, not blocked.
- A task that comes from messages names them: give `tasks_create` their ids in `messages`.
