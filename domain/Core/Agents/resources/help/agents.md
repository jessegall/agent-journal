---
position: 700
---
# Agents

The agents that work for you, each with its own name, memory and work.

## Where an agent runs

- **On the server.** It uses the programs on the server, and can access your machine only if you give it a folder there.
- **On your own machine**, in a terminal. It works in the folder you started it in.

## Subagents

An agent can start a subagent for one job. A subagent that only reads, such as one with the Researcher or Reviewer profile, works in the main agent's folder and changes nothing there. Turn on **Read only** for a profile to do that. A subagent that changes files gets a separate copy on its own branch.

A subagent on your machine changes files only in its folder. It may read other folders, but never keys, sign-ins or private files, such as browser profiles, shell history and database dumps. To keep it in its own folder, turn off **Read other folders** in the settings of the chat.

Its copy is removed once its work has been merged and read. Work that is not merged yet is never thrown away.

## Before each step

Before an agent uses a tool, the journal checks that it is allowed. This is very fast, so agents hardly wait, and many can work at the same time.

While the journal is being updated, the agent waits for it.

## Its context

The page of an agent shows how full its context is: how much of the conversation it can still hold. The agent sees this too, so it can save what it must not forget.
