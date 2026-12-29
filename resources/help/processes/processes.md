---
position: 900
subject: Processes
icon: term
---
# Processes

A process is a command an agent runs that takes a while, such as a test suite or a build. You can follow its output while the agent keeps working.

## Why a process has to wait

Only a few processes run at the same time, across all agents. The others wait for their turn and for enough free memory. The list shows the type of each:

- **Long**: the usual one. You choose [how many run at once](setting:engine.processes_at_once).
- **Short**: for commands that finish within a minute. Twice as many run at once, unless you [choose another number](setting:engine.short_processes_at_once).
- **No limit**: starts right away, such as a server.
- **Other machine**: also starts right away, because the work runs on another machine.

The agent chooses the type when it starts a process.

## What stops a process

- The agent stops it, or you do.
- It has been idle, with no output, for a while.
- Its agent is asked whether it still needs to run, and doesn't answer.

A server runs until somebody stops it. You can change these times in the [settings](setting:engine.idle_command_stop_minutes).

## Find one

All processes are listed under [Settings, Processes](page:settings.processes), with their output.
