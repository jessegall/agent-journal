# Tasks

Use a task to track a specific piece of work.

## Your assignments

- Find your work with `tasks_assigned`; use `tasks_list` to look for another task. Start with `tasks_start`.
  If you have several started tasks, choose one with `tasks_focus`. Use `tasks_log` for significant progress
  and `tasks_edit` for an agreed change to the brief.

- Use `tasks_abandon_dependency` when you no longer want to wait to start a task.
- Use `tasks_resume_run` to take up an unfinished run and keep its work history.

## Waiting

Use `tasks_block` when you cannot continue. Say what prevents progress.

## Next action

Check these questions in order and stop at the first yes.

1. **Is the work done and checked?** Finish it with `tasks_finish`, saying what was done.
2. Has the work been cancelled? Record why with `tasks_cancel`.
3. Is something outside your control preventing progress? Record it with `tasks_block`.
4. Did you find separate work? Create a task with `tasks_create` if the user requested it or an agreed plan calls for it.
5. Otherwise continue working and record significant progress with `tasks_log`.
