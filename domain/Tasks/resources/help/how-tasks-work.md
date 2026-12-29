---
position: 200
---
# How tasks work

A task is one piece of work with a number, a brief that says what to do, and an assignee: you, an agent, or nobody yet.

## Task statuses

| Status | What it means |
|---|---|
| Open | nobody works on it |
| Started | somebody works on it now |
| Testing | it is built and being tested |
| Blocked | it is waiting for something, and says what |
| Done | the work is finished, with a summary of what was done |
| Cancelled | it is not needed any more |

## Assign a task to an agent

Ask for it in the chat, or create the task yourself and choose an assignee. An agent works on one task at a time, then starts the next one automatically: a critical one first, then the next task of its started plan, then by priority.

## Blocked and waiting

A blocked task says why, and what it waits for: another task, your answer, a plan, a time or a command that passes. It opens by itself once that is true. Without anything to wait for, it needs you.

An open task nobody gets says why, such as “No agent online” or “Starts by hand”. An agent that stops with a task started is asked once to go on; after that the task goes back.

## Follow the work

Open a task to read its log: the agent writes its progress there. Changes from what you asked for are marked.

> [!NOTE]
> You set after how many edits an agent is asked to update the log in the [settings of Tasks](setting:tasks.edits_before_log).

## How agents use tasks

An agent reads the whole task with [task_overview](tool:task_overview), and changes it with [tasks_update](tool:tasks_update).
