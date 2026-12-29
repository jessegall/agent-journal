---
position: 1140
---
# How scripts work

A script is a short rule the journal runs for you when something happens: an agent stops, a message comes in, a file changes. Use it for things that should happen every time, without having to ask an agent.

## What one looks like

It begins with `ON` and an event, and ends with `END`. This one reminds an agent to read a checklist whenever you write about a deploy:

```text
ON Journal.Agents.Hooks.PromptSubmitted AS prompt
  IF prompt.prompt CONTAINS "deploy"
    SEND "Read the rollout checklist before you deploy."
  END
END
```

The editor shows each error with its line number, and has many examples to start from.

## Let an agent write it

You do not have to know the language. Say what you want: "Write a script that stops an agent from finishing until the tests pass." The agent writes it, tests it, and lets you review it.

## Try it first

**Run tests** simulates the event the script waits for, and shows what the script would do. Nothing is sent or changed.

## A script or an automation?

A script reacts right away to what an agent does. An [automation](help:automation/how-automations-work) starts at a time you choose, or when a check fails.
