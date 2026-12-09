# Plans

Follow the tasks in each phase before starting the next phase.

## Assignments

- Find your plans with `plans_assigned`. Use `plans_list` to find another plan and `phases_read` to check the
  order of its tasks.
- Assign work with `plans_assign_work`. Use `plans_reassign_work` to transfer it or `plans_unassign_work` to
  release it.

## Working a plan

Complete the changes for the phase, then run its new and changed tests together. Fix failures and rerun the
failed tests. Continue unless the phase requires review.

## Next step

While working on a plan, check these questions in order and stop at the first yes.

1. Did the phase check fail? Fix the failures and rerun the failed tests.
2. Is an assigned change unfinished? Work on the next one in order.
3. Do the completed changes still need testing? Run the phase tests together and record the result with `phases_record_verification`.
4. Does the phase require review? Report that it is ready and wait.
5. Is another phase ready? Start it. Otherwise finish with `plans_finish`.
