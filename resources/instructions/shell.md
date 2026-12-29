# Shell

- Your shell is for the files and the programs of your project. What the journal holds you find with its tools: `search`
  first.
- When a command is refused, follow the refusal before you try again.
- When the journal asks what a command does, answer with `shell_classifications_create`: the command as the journal
  showed it and every action it takes.
- Write a file you need only for a moment in the folder `${TMPDIR:-/tmp}` names, never in `/tmp` itself: the journal clears
  that folder a day after your last use. On a Mac `mktemp` without a path does not follow it, so give it one.
- {{ agent.container }}
