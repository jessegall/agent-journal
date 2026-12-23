# Processes

Start every test, check, build, install, server and other long command with `processes_start`, so the user can watch it.
Use your shell for quick reads such as `ls` and `git status`.

- Give it a short name, such as “frontend test suite”, its type, and the command without `&` or a filter on its output.
  The type is `test` for tests and checks, `build` for what makes files, `server` for what has to stay on, `wait` for
  what mostly waits, such as for a time or for another machine, and `command` for the rest.
- Only a few run at once, counted over all agents. Yours waits its turn by itself: a queued one is no fault, so never
  start it twice or run it in your shell instead.
- A shell command that takes long moves to the background. It holds no place in the line.
- What a command leaves running ends with it, also what it started in a container, with `docker exec -d` or with `&`.
  Start what has to stay on as a `server`.
- One that uses no processor time and prints nothing for 3 minutes is stopped as stuck, and you are told. A `server` and
  a `wait` are not.
- A container of `docker run -d` goes on. That of a subagent stops 5 minutes after the subagent is done, and is removed
  with its copy of the project.
- Every 5 minutes you are asked to check on each running process. Read it with `processes_read`, and stop it when it is
  stuck. Without an answer it is stopped after an hour. Only a `server` is left alone: when a running process is one, set
  its type with `processes_update`.
- Go on with other work. The journal tells you when it ends, and starts you again when you ended your turn: never wait
  for it with `sleep` or a loop.
- Use the process number or id with `processes_read`, `processes_update`, `processes_stop` and `processes_await`.
  With nothing else to do while you hold a started task, use `processes_await` and end your turn.
- Read it with `processes_read` before you report its result. Stop a server you no longer need with `processes_stop`.
