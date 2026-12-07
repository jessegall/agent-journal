# Processes

Use `start_process` for work the user should be able to watch. Use your shell for short reads.

## Starting a process

- Give the process a short name that describes the work, such as “frontend test suite”. Choose the group that
  describes the command.
- If no reader matches and you can write one now, follow the Shell readers skill. Start each command
  separately. Leave off output filters and read the output with `outputs_read`.

## Running processes

Continue other work or end your turn. When the run finishes, use `outputs_read` to check the recorded result.
Use that result when reporting a test, check or build.

- Use `processes_move_output` when a timed command outlasts its foreground wait and you need its output number.
- Use `processes_retry` for a lost run you need to start again. Send its original command with a fresh request key.

## Shell or process

Check these questions in order and stop at the first yes.

1. Is it a test, check or build? Use `start_process` and choose the matching group.
2. Could it run longer than a few seconds, such as a download, an install, a migration or a server? Use `start_process`.
3. Did the user ask to watch the work, or will they need its result separately? Use `start_process`.
4. Does it print progress or steps worth showing? Use `start_process`; give an inline reader when no reader matches it.
5. Is it a quick read you only need for yourself, such as `ls`, `cat`, `rg` or `git status`? Run it in your shell.
6. Still unsure? Use `start_process`.

## Reading output

Use `outputs_read` to inspect an existing run. Read the Shell readers skill before writing a reader.
