---
position: 700
---
# Agents

The agents that work for you, each with its own name, memory and work.

## Where an agent runs

- **On the server.** It has its own programs, and reaches your machine only when you give it a folder there.
- **On your own machine**, in a terminal. It works in the folder you started it in.

## Subagents

An agent can start a subagent for one job. A subagent that only reads, such as one of the profile Researcher or Reviewer, works in the folder of the agent that starts it and changes nothing there. You switch that on for a profile with **Only reads**. One that changes files gets a copy of its own, on a branch of its own.

A subagent on your machine stays in its folder. It can read what its brief names, and nothing else outside it, unless you allow that in the settings of the chat.

When its work is merged and read, its copy is removed. Work that is not merged yet is never thrown away.

## Before each step

Before an agent uses a tool, it asks the journal whether it may. The journal has the answer ready while the agent still thinks, and a small, fast program gives it. So the agent hardly waits, and many agents can work at once.

While the journal is being updated, the agent waits for it.

## Its context

The page of an agent shows how full its context is. The agent is told so as well, so it writes down what it must not forget.
