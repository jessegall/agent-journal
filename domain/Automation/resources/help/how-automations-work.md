---
position: 1100
---
# How automations work

An automation starts work in a chat without you: at a set time, when someone writes a certain word, when a check fails, or when something happens in the journal.

## What makes it start

| Start | For example |
|---|---|
| At a time | every weekday at 08:45, or every 20 minutes |
| Words in a chat | somebody writes “stuck” |
| A check fails | the tests on main fail |
| An event | a task is completed |

## What it does

It sends a message to a chat, and the agent in that chat starts working on it. Some parts of the journal add other actions, such as creating a task.

## Limit how often it runs

To stop it from running too often, limit it to **Once**, **Hourly** or **Daily**. A [check](help:automation/checks) that keeps failing starts it only the first time.

## Pause it, or run it now

Switch it off at the top of its page. Choose **Run now** to try it right away.

## Let an agent make one

Ask in the chat: “remind me about this every Friday”. The agent makes it with [automations_create](tool:automations_create). If it works outside that chat, it only starts after you approve it.
