# Processes

A process is a command the journal runs for you and shows to the user while it runs: a card with its name, its progress and its result. Your own shell runs short commands quietly; `start_process` runs the ones the user wants to watch.

## Starting a process

- Start it with `start_process`: the command, a `name`, a `group`, and optionally a `folder` and a `reader`.
- The `name` says what the process is, in the words the user reads on its card: "frontend test suite", "download the podcast", "build the docs". Never the command itself.
- The `group` says what kind of work it is: `tool`, `script`, `test`, `check` or `build`. It also classifies a program the journal does not know yet.
- Leave the `reader` out and the journal picks the reader that matches the command. Give one inline only when none matches and you can write it on the spot: progress line, step line, outcome lines, summary line and the failure field. The journal-shell-readers skill says how.
- Start one command per process, written as you would type it, `bash -lc '...'` included. A list of commands (`;`, `&&`, `||` or a new line) is refused: start each on its own.
- `start_process` does not run pipes: a pipe and what follows it are dropped and you are told. Read the whole output with `outputs_read`.

## While it runs

- The call returns at once with the output number. Do not wait, sleep or poll: go on with other work or end your turn. The journal tells you when the result is in.
- Read the output with `outputs_read` at any time, by its number. Never run the command again to see its output.
- A test, check or build counts only by its result, never by text you paste.

## Shell or process

Go down these steps and stop at the first yes.

1. Is it a test, check or build? Use `start_process`, with group `test`, `check` or `build`.
2. Could it run longer than a few seconds, such as a download, an install, a migration or a server? Use `start_process`.
3. Would the user want to watch it or see its result on its own card, because it changes something they care about or they asked for it? Use `start_process`.
4. Does it print progress or steps worth showing? Use `start_process`; give an inline reader when no reader matches it.
5. Is it a quick read you only need for yourself, such as `ls`, `cat`, `rg` or `git status`? Run it in your shell.
6. Still unsure? Use `start_process`: a card the user did not need costs little, a process the user could not see costs their trust.

## Reading what exists

- `outputs_read` reads a process's output by its number.
- The journal-shell-readers skill, loaded when you need it, says how to write a reader.
