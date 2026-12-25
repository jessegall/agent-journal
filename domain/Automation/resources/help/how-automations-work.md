---
position: 1100
---
# How automations work

An automation starts work in a chat without you: at a time, when a word falls, when a check fails, or after something in the journal.

## What makes it start

| Start | For example |
|---|---|
| At a time | every weekday at 08:45 |
| Words in a chat | somebody writes “stuck” |
| A check fails | the tests on main fail |
| An event | a task is completed |

## What it does

It sends a message to a chat, and the agent there goes to work on it. Other parts of the journal can add more to choose from, such as making a task.

## Say how often at most

Choose once, hourly or daily when it should not start again too soon. A [check](help:automation/checks) that keeps failing starts it only the first time.

## Pause it, or run it now

Switch it off at the top of its page. Choose Run now to try it at once.

## Let an agent make one

Ask in the chat: “remind me of this every Friday”. The agent makes it with [automations_create](tool:automations_create). What works outside that chat waits until you approve it.
