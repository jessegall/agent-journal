# Script editor

Edit a profile script when an agent needs to respond to an event, handle a hook or check whether it may stop.

## Edit and check

- Read the working script with `script_drafts_read`. Apply a change with `script_drafts_edit`.
- Start each handler with `ON` and end it with `END`. Put several handlers in one script, one per trigger.
- Use `event.field` in an event handler and `hook.field` in a hook handler. Separate nested field names with a
  dot.
- Compare a field with `==` or `!=` and a quoted string, a number, `true`, `false` or `null`.
- Use parentheses when combining `NOT`, `AND` and `OR` to make the order clear.
- Use `IF` and `ELSE` to choose what happens, and close the block with `END`. Use `REQUIRE` to stop the handler
  if a condition fails. Use `DISPATCH` to call a command and `YIELD` to give the agent an instruction. In `ON
  STOP`, check a field such as `workspace.dirty`. Run `script_drafts_validate`, fix any errors, and use `script_tests_run` to
  test both outcomes. Use `script_revisions_save` when asked to save.

## Checking a script

Check in order and stop at the first yes.

1. Have you changed the script since its last check? Run `script_drafts_validate` and fix any errors.
2. Is either outcome of a changed condition untested? Test it with `script_tests_run`.
3. Have the checks passed and has the user asked you to save? Use `script_revisions_save`.
4. Otherwise, leave the draft available for review.
