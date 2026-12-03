# Tasks

A task is one unit of work: open, started, then finished or cancelled. It may be blocked while it waits on something,
and it keeps a log of what happened to it.

## The tasks you hold

- `tasks_assigned` lists the tasks you hold; `tasks_list` searches every task you may read.
- `tasks_start` makes a task the work in hand; `tasks_focus` chooses which started task you work on now.
- `tasks_log` writes where a task stands after each step that matters.
- `tasks_finish` ends it with what was done and what was not; `tasks_cancel` ends it with why.
- `tasks_create` files new work you found; `tasks_edit` changes a task's title or brief.

## Waiting

A wait is a block the journal can see, never words in a log line. `tasks_block` records what the task waits on; a
blocked task is handed to no one until it opens.

## What do I do with this task? The ladder

Go down these steps for the task in hand. Stop at the first yes.

1. **Is the work done and checked?** Finish it with `tasks_finish`, saying what was done.
2. **Does it wait on something you cannot do now?** Block it with `tasks_block`, naming what it waits on.
3. **Did you find more work it does not cover?** File it with `tasks_create`; do not grow this task.
4. **Is it no longer right, because the ask changed?** Cancel it with `tasks_cancel`, saying why.
5. **Otherwise** work it, and log each step that matters with `tasks_log`.
