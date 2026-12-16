# Shell

Use your shell for short commands, and `processes_start` for tests, checks, builds and work the user wants to watch.

## Running commands

If a command is refused, fix the problem described before retrying. When the journal asks you to classify a command,
use `shell_classifications_create` with the command as the journal showed it and every action it takes.

## Command results

Check these questions in order and stop at the first yes.

1. Was the command refused? Follow the correction before trying again.
2. Is the command still running as a process? Continue other work or end your turn.
3. Did the journal ask you to classify it? Classify it as above.
4. Has the command finished? Read its output with `processes_read` and report the recorded result.
