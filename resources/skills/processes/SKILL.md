---
name: Processes
description: "Read at the start of every session: how to run tests, builds, servers and other long commands."
required: true
---

Start every test, check, build, install, server and other long command with `processes_start`, so the user can watch it.
Use your shell for quick reads such as `ls` and `git status`.

- Give it a short name, such as “frontend test suite”, its type, and the command without `&` or a filter on its output.
  The type is `test` for tests and checks, `build` for what makes files, `server` for what has to stay on, `monitor`
  for what only watches or waits, such as for a time or for another machine, and `command` for the rest. A `server` and a
  `monitor` start at once.
- Let the output stream, so the user sees it move: no quiet flag such as `--no-progress` or `--silent`, and nothing that
  holds lines back. A command that runs several after each other lets all of them write to this one output, each after a
  line that names it, never to files of their own.
- Only a few run at once, counted over all agents. Yours waits its turn, and for enough free memory, by itself: a queued
  one is no fault, so never start it twice or run it in your shell instead. `processes_read` shows what it waits for.
- Set `isShort` for one that is done within a minute, such as the tests of one file. Short ones have places of
  their own, so they do not wait for the long ones.
- Set `isExternal` for one whose work runs on another machine, such as a deploy, tests on a server or a check at a
  service. It starts at once, as it needs nothing here. A container on this machine is not external.
- Know that one takes much memory, such as a large build? Give it as `memoryMegabytes`. It counts only the first time: the
  journal measures what the same command really took, and counts with that from then on.
- A shell command that takes long moves to the background. It holds no place in the line.
- What a command leaves running ends with it, also what it started in a container, with `docker exec -d` or with `&`.
  Start what has to stay on as a `server`.
- One that uses no processor time and prints nothing for 3 minutes is stopped as stuck, and you are told. A `server`, a
  `monitor` and an external one are not.
- A container of `docker run -d` goes on. One with `test` in its name stops when your turn has been over for 5 minutes
  and nothing you started runs, and you are told. Every container of a subagent stops then, and is removed with its copy
  of the project.
- In a container of the journal, a limit such as `--cpus` or `--memory` on a container you start yourself does nothing.
  All you start there shares one limit: half of the processors, and the memory for agents.
- After 5 minutes in which a process prints nothing and uses no processor time you are asked to check on it, and after
  every hour for one that works. Read it with `processes_read`, and stop it when it is stuck. Without an answer it is
  stopped after an hour. Only a `server` is left alone: when a running process is one, set its type with
  `processes_update`.
- Go on with other work. The journal tells you when it ends, and starts you again when you ended your turn: never wait
  for it with `sleep` or a loop.
- `processes_index` lists yours that run or wait, and with the filter `all` also those that ended.
- Use the process number or id with `processes_read`, `processes_update`, `processes_stop` and `processes_await`.
  With nothing else to do while you hold a started task, use `processes_await` and end your turn.
- Read it with `processes_read` before you report its result. Stop a server you no longer need with `processes_stop`.
- `processes_stop_all` stops everything you run or have in the line, or all of an agent below you. You get no message
  about what you stopped yourself.
