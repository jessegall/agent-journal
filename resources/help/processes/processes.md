---
position: 900
subject: Processes
icon: term
---
# Processes

A process is a command an agent runs that takes a while, such as a test suite or a build. You see it move while the agent goes on.

## Why one waits

Only a few run at once, counted over all agents. The others wait for their place, and for enough free memory. The list shows which kind each is:

- **Long**: the usual one. You choose [how many run at once](setting:engine.processes_at_once).
- **Short**: for what is done within a minute. Twice as many run at once, unless you [choose another number](setting:engine.short_processes_at_once).
- **No limit**: starts at once, such as a server.
- **Other machine**: starts at once too, as the work runs elsewhere.

The agent says which it is when it starts one.

## What stops one

- The agent stops it, or you do.
- It uses no processor time and prints nothing for a while.
- Its agent does not say that it still has to run.

A server runs until somebody stops it. The times stand in the [settings](setting:engine.idle_command_stop_minutes).

## Find one

Every process stands under [Settings, Processes](page:settings.processes), with what it printed.
