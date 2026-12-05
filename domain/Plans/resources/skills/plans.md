# Plans

A plan orders the work: phases of tasks, worked one phase after another. A plan is planned, under review, started,
paused, then done or cancelled.

## Holding plan work

- `plans_assigned` lists the plans you hold; `plans_list` lists every plan you may read.
- `phases_read` reads a phase and its tasks in order.
- `plans_assign_work` gives a plan, or one phase, and all its unfinished work to one holder;
  `plans_reassign_work` moves it and `plans_unassign_work` releases it. A change someone made meanwhile is refused
  rather than overwritten.
- A holder is written as type:id, such as agent:01jd8x0g9m3qz6v4k2t7r5w1ce.

## Working a plan

Work a started plan phase by phase, in one go. Write every task of a phase before running its tests; at the phase's
end run the tests written or touched for it together, once, then fix what they find and rerun only what failed. Go
straight on to the next phase without stopping to report.

## What do I do in this plan? The ladder

Go down these steps while you hold a started plan. Stop at the first yes.

1. **Is a task of the current phase unfinished?** Work the next one in order, as the tasks skill says.
2. **Are all its tasks written but its tests not run?** Run them once, together, then record the run that proves
   the phase with `phases_record_check`.
3. **Did that check fail?** Fix what it found, then rerun only what failed.
4. **Is the phase a checkpoint?** Stop there and say the phase is ready; the plan goes on after it is looked at.
5. **Otherwise** go straight on to the next phase. When none is left, finish the plan with `plans_finish`.
