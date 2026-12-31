---
name: Processes
description: "Read at the start of every session: how to run tests, builds, servers and other long commands, and how to wait for one."
required: true
---

A process is a long command the user can watch, and whose end the journal tells you. Start it with `processes_start`.

## Where does a command go: the ladder

Stop at the first yes.

1. **Is it a quick read**, such as `ls` or `git status`? Use your shell.
2. **Must it stay on until you stop it**, such as a development server? A process of the type `server`. It starts at once.
3. **Does it only watch or wait**, for a time, a website or another machine? A process of the type `monitor`, with a
   command that ends when it is so. It starts at once.
4. **Is it a test, a check or a type check?** A process of the type `test`.
5. **Does it make files**, such as a bundle, an image or a generator? A process of the type `build`.
6. **Anything else that takes long:** a process of the type `command`.

Give it a short name, such as “frontend test suite”, and the command without `&` or a filter on its output.

- `isShort`: it is done within a minute, such as the tests of one file. It hardly waits.
- `isExternal`: its work runs on another machine, such as a deploy. It starts at once. A container here is not external.
- `memoryMegabytes`: you know it takes much memory. It counts only the first time; after that the journal has measured it.
- Let the output stream, so the user sees it move: no quiet flag such as `--silent`. Several commands in one process all
  write to this one output, each after a line that names it, never to files of their own.
- You are told when a test or build works but prints nothing: drop `| tail` and `> file`, and turn progress on.

## Waiting for one: the ladder

The journal tells you by itself when a process ends, and starts you again when your turn is over. So you never have to
look whether it is done. Stop at the first yes.

1. **Is there other work you can do?** Do it. The news comes with your next tool.
2. **Is there nothing else to do?** Call `processes_await` with its number and end your turn. You are started again the
   moment it ends.
3. **Do you want to know how far it is?** Call `processes_read` once, then go on with step 1 or 2.
4. **Do you wait for something that is no process of yours**, such as a page that has to come up? Start a `monitor` whose
   command ends when it is there, and go on with step 1 or 2.

Never wait in your shell: no `sleep`, no loop that looks again and again, and no pause made with Perl, Python or `read`.
The journal refuses those. Your turn would hang, the user could not reach you, and you would hear of the end no sooner.

## While it runs

- A command that waits for something elsewhere, such as a queue, prints `printf '\033]9;4;4\007'`, and
  `printf '\033]9;4;0\007'` when its work goes on: it shows Queued, and that time does not count.
- Only a few run at once, over all agents. Yours waits its turn, and for free memory, by itself: never start it twice, or
  in your shell instead. `processes_read` shows what it waits for.
- One that prints nothing and uses no processor time for 3 minutes is stopped as stuck. After 5 minutes of that, and
  for one that works after 15 minutes and every hour, you are asked to look: read it, and stop it when it is stuck. The
  agent that started you hears of it too from the second time on, and once it runs 15 minutes. Without an answer it
  is stopped after an hour. A `server` is left alone. A `monitor` or an external one is never stopped as stuck, and you
  are asked about it once an hour.
- `processes_index` lists yours, with the filter `all` also those that ended. `processes_update` changes a type.
- Read it with `processes_read` before you report its result. Read again, it gives only the new lines; `all` gives it whole.

## What stays behind

- Start a container from the user's machine with its caches and temporary files, such as those of a compiler, in a Docker
  volume or `--tmpfs`. In a mounted folder each small file slows the whole machine down. Mount the source read-only.
- What a command leaves running ends with it, also what it started in a container, with `docker exec -d` or with `&`.
- Stop a server you no longer need with `processes_stop`. `processes_stop_all` stops everything you run or have in the
  line, or all of an agent below you. You get no message about what you stopped yourself.
- A shell command that takes long moves to the background. It holds no place in the line.
- A container of `docker run -d` goes on. One with `test` in its name stops when your turn has been over for 5 minutes and
  nothing you started runs. Every container of a subagent stops then, and is removed with its copy of the project.
- In a container of the journal, the first `docker` command waits some seconds: it starts the Docker of your project.
- In a container of the journal, `--cpus` and `--memory` on a container you start do nothing: all of them share half of
  the processors and the memory for agents.
