---
position: 900
subject: Processes
icon: term
---
# Processes

A process is a command an agent runs that takes a while, such as a test suite or a build. You see it move while the agent goes on.

## Why one waits

Only a few run at once, counted over all agents. The others wait for their place, and for enough free memory. You choose [how many run at once](setting:engine.processes_at_once).

## What stops one

- The agent stops it, or you do.
- It uses no processor time and prints nothing for a while.
- Its agent does not say that it still has to run.

A server stays on until somebody stops it. The times stand in the [settings](setting:engine.idle_command_stop_minutes).

## Find one

Every process stands under [Settings, Processes](page:settings.processes), with what it printed.
