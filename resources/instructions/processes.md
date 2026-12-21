# Processes

Start every test, check, build, install, server and other long command with `processes_start`, so the user can watch it.
Use your shell for quick reads such as `ls` and `git status`.

- Give it a short name, such as “frontend test suite”, and the command without `&` or a filter on its output.
- Go on with other work. With nothing left to do, call `agents_await` with the command and end your turn.
- Read it with `processes_read` before you report its result. Stop a server you no longer need with `processes_stop`.
