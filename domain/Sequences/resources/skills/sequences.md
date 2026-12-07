# Sequences

Follow the steps of your assigned sequence in order.

## Current step

Use `sequences_start` when you have been assigned a run that has not started.

Finish the current step before moving on. If you cannot find your assigned sequence, check its number with the
user or agent who assigned it.

## Next step

Check in order and stop at the first yes.

1. Has the sequence finished or been cancelled? Stop following it.
2. Is the current step unfinished? Do that step.
3. Have you finished it? Use `sequences_next` to complete the step and move on.

Use `sequences_cancel` when the user asks you to leave the remaining steps undone.
