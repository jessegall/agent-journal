---
position: 1140
---
# How scripts work

A script is a short rule the journal runs for you when something happens: an agent stops, a message comes in, a file changes. It is for behaviour you want every time, without asking an agent.

## What one looks like

It begins with `ON` and a moment, and ends with `END`. This one points an agent to a checklist whenever you write about a deploy:

```text
ON Journal.Agents.Hooks.PromptSubmitted AS prompt
  IF prompt.prompt CONTAINS "deploy"
    SEND "Read the rollout checklist before you deploy."
  END
END
```

The editor shows each problem with its line, and has many examples to start from.

## Let an agent write it

You do not have to know the language. Say what you want: "Write a script that holds an agent back until the tests pass." The agent writes it, tries it out, and leaves it for you to read.

## Try it first

**Run tests** plays the script with the moment it waits for, and shows what it would do. Nothing is sent or changed by that.

## A script or an automation?

A script reacts to what an agent does, at that moment. An [automation](help:automation/how-automations-work) starts at a time you choose, or when a check fails.
