---
position: 200
---
# How tasks work

A task is one piece of work with a number, a brief and somebody who does it: you, an agent, or nobody yet.

## Where a task stands

| Status | What it means |
|---|---|
| Open | nobody works on it |
| Started | somebody works on it now |
| Testing | it is built, and tried out |
| Blocked | it waits for something, which it names |
| Done | the work is over, and it says what was done |
| Cancelled | it is not needed any more |

## Give one to an agent

Ask for it in the chat, or make the task yourself and choose who does it. An agent works on one task at a time and starts the next one by itself, the highest priority first.

## Follow the work

Open a task to read its log: the agent writes there where it stands. Work that differs from what you asked is marked.

> [!NOTE]
> How soon an agent is asked for a new line in the log stands in the [settings of Tasks](setting:tasks.edits_before_log).

## What an agent does with it

An agent reads a task whole with [task_overview](tool:task_overview), and changes it with [tasks_update](tool:tasks_update).
