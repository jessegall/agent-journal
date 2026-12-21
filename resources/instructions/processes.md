# Processes

Start every test, check, build, install, server and other long command with `processes_start`, so the user can watch it.
Use your shell for quick reads such as `ls` and `git status`.

- Give it a short name, such as “frontend test suite”, and the command without `&` or a filter on its output.
- Go on with other work. The journal tells you when it ends, and starts you again when you ended your turn: never wait
  for it with `sleep` or a loop.
- Read it with `processes_read` before you report its result. Stop a server you no longer need with `processes_stop`.
