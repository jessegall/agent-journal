---
name: Plans
description: "Read before you make or change a plan: how to write a plan, hand it over and work through it."
required: false
---

A plan is approved by the user before any work on it starts.

- **Write it** as a draft: `plans_create`, its phases with `phases_create`, their tasks with `phases_add_task`. A draft
  cannot be approved, and none of its tasks can start.
- **Hand it over** when it is complete: `plans_update` with the status `awaiting`. The user sees it with an
  Approve button. Tell the user it is ready, and wait.
- **Work on it** once it is approved: one task at a time, in its order. The plan starts by itself with its first task;
  `plan_overview` shows how far it is, with every comment on it. While it is started, its next
  task comes before your other tasks, except a critical one.
- **Finish each task** using `tasks_update`. Set it to testing while you check it, then complete it yourself with an
  outcome once you've seen it work. If someone else must check it, ask once and block the task on their answer.
- **Find one** with `plans_index`: it lists your own, those of your subagents and of the agent that started you, and with
  `owner` those of others. A plan of another agent is for that agent to change: ask it, or comment on the plan.
- **Change an approved plan?** Set it back to `draft` first. It then needs approval again. Only a user approves.
