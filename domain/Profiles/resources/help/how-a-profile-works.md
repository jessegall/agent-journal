---
position: 800
---
# How a profile works

A profile decides what an agent may use and change, which model it runs on, and which checks must pass before it stops.

## Checks that must pass

Each check is a command with a name. An agent that changed files can't stop until all checks pass.

| Name | Command |
|---|---|
| Tests | `npm test` |
| Types | `mypy src` |
| Build | `dotnet build` |
| Style | `gofmt -l .` |

## What an agent may do

You choose the tools, the folders it may change, and the secrets it may use without seeing them. What the profile does not allow is refused, and the agent is told why.

## Which profile?

If an agent only needs to look into something, give it a profile that can't change files. Use a profile that can for the actual work. A subagent has its own profile, so it can be allowed less than the main agent.
