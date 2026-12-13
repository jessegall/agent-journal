# Processes

Start a process with `processes_start` for work that keeps running while you go on, so the user can watch it. Use your
shell for short reads.

## Starting a process

Give the process a short name that describes the work, such as “frontend test suite”. Write the command as you would in
your shell, without a filter on its output and without `&` at the end.

## While it runs

Continue other work. When you have nothing left to do until it ends, call `agents_await` with the command and end your
turn: you are called back when it ends. Read it with `processes_read` before you report its result. Stop a server you
no longer need with `processes_stop`.

## Shell or process

Check these questions in order and stop at the first yes.

1. Is it a test, a check or a build? Use `processes_start`.
2. Could it run longer than a few seconds, such as a download, an install, a migration or a server? Use
   `processes_start`.
3. Did the user ask to watch the work? Use `processes_start`.
4. Is it a quick read you only need for yourself, such as `ls`, `cat`, `rg` or `git status`? Run it in your shell.
5. Still unsure? Use `processes_start`.

## Reading earlier work

Use `processes_read` with the id of a process that ended to read what it printed and the code it ended with.
