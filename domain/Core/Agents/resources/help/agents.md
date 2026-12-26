---
position: 700
---
# Agents

The agents that work for you, each with its own name, memory and work.

## Where an agent runs

- **In a container of the journal.** It has its own programs, and reaches your computer only when you give it a folder there.
- **On your own computer**, in a terminal. It works in the folder you started it in.

## Subagents

An agent can start a subagent for one job. A subagent that only reads works in the folder of the project. One that changes files gets a copy of its own, on a branch of its own.

A subagent on your computer stays in its folder. It can read what its brief names, and nothing else outside it, unless you allow that in the settings of the chat.

When its work is merged and read, its copy is removed. Work that is not merged yet is never thrown away.

## Before each step

Before an agent uses a tool, it asks the journal whether it may. The journal has the answer ready while the agent still thinks, so the agent hardly waits.

With **Rust answers tools** on, under [Developer](page:settings.developer), a small, fast program gives that answer, and many more agents can work at once. Off, the journal gives it itself. The answer is the same.

While the journal is being updated, the agent waits for it.

## Its context

The page of an agent shows how full its context is. The agent is told so as well, so it writes down what it must not forget.
