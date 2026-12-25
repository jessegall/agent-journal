---
position: 800
---
# How a profile works

A profile decides what an agent may use and change, which model it runs on, and which checks must pass before it stops.

## Checks that must pass

Each is one command, with a name. An agent that changed files is held until they pass.

| Name | Command |
|---|---|
| Tests | `npm test` |
| Types | `mypy src` |
| Build | `dotnet build` |
| Style | `gofmt -l .` |

## What an agent may do

You choose the tools, the folders it may change, and the secrets it may use without seeing them. What the profile does not allow is refused, and the agent is told why.

## Which profile?

Give an agent that only looks into something a profile that cannot change files. Keep one that can for the work itself. A subagent gets a profile of its own, so it can have less than the agent that started it.
