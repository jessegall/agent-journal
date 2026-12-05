# Script editor

A profile script reacts to events and hooks or checks a stop.

## Edit and check

- Read the working script with `script_drafts_read`. Apply a change with `script_drafts_edit`.
- Start each handler with `ON` and end it with `END`. Put several handlers in one script, one per trigger.
- In an event handler, read exported fields with `event.field`. In a hook handler, use `hook.field`. Follow nested fields with dots.
- Compare a field with `==` or `!=` and a quoted string, a number, `true`, `false` or `null`.
- Combine conditions with `AND`, `OR` and `NOT`. `NOT` binds first, then `AND`, then `OR`. Use parentheses to group conditions.
- Use `IF` and optional `ELSE` to choose a branch. Close the branch with `END`. Use `CHECK` to end the handler when a condition fails.
- Use `DISPATCH` to call an available command with named arguments. Use `YIELD` to return guidance. In `ON STOP`, test the existing object members, such as `workspace.dirty`.
- Run `script_drafts_check`, fix its diagnostics, and use `script_tests_run` to rehearse both sides of any changed branch. Save the checked revision with `script_revisions_save` when asked.

```text
ON EVENT Core.Messages.Events.MessageRead
  IF event.reader.type == "agent" AND event.inboxId != ""
    YIELD "Review the work before stopping."
  END
END

ON PromptSubmitted
  CHECK hook.prompt.nativePromptId != null
END
```
