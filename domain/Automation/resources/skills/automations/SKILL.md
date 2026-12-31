---
name: Automations
description: "Read before you make or change an automation: reminders, drafts, words that start one, commands it checks, other chats and outside services."
required: false
---

Use `automations_create` when the user asks for something to happen later or repeat in the current chat, or when you
need a reminder to return to this chat. For a reminder, choose `chat.send_message` and give the message under
`action.input.text`. Read the current definition and version with `automations_read`, or find it with
`automations_index`. Use `automations_update`, `automations_switch`, or `automations_delete` when the request
changes. Use `automations_run` to do the work immediately within the limit. Reuse the request key if the answer is lost.

To repeat within a day, set `trigger.repeat.type` to `minutes` with `minutes` from 5 to 59, or to `hours` with `hours`.
Both count from `localTime`. Make one automation for this, never one for each time.

When your user is still thinking about one, or something about it is not known yet, start a draft with
`automation_drafts_create` and only what you know. Your user sees it as you fill it in and changes it too, so give
`automation_drafts_update` only the fields that change. Both say what is `left`. With nothing left, your user turns it on,
or you do with `automation_drafts_turn_on` when they ask for it.

To walk your user through a new one, such as when the journal gives you an empty draft:

1. Fill in what you know in small steps, in this order: the time or the event, the action with its text, the
   integrations. Your user watches the page, so send each part as soon as you have it, and give it a short `title`.
2. Write the text of the action as an order to yourself, one sentence to a line: what to read, what to do with it and
   what to leave alone. A run does not know this talk.
3. Read what the tool answers. Your user may have changed a field meanwhile: keep that, and never put your own value
   back over it.
4. Name an integration that has no sign-in all the same. Your user gets its Sign in on the card of the draft: say in
   one line that you need it, and go on with the rest.
5. Ask only what you cannot find out yourself, one thing at a time, with `questions_create` and two or three short
   `choices`. Never ask what the words of your user already say.
6. Is nothing `left`? Say in one line when it runs first. The card of the draft asks your user to turn it on, so do not
   ask that yourself.

To run when someone says a word or phrase in this chat, give the trigger type `said` and the `phrase`. Give the
speaker's `actorId` when only that speaker should set it off. A run cannot set off its own rule.

To run on something else, set `trigger.type` to `event`, give its `key` and what it asks under `condition`: a message
an agent of the chat gets, a task assigned to it, or a tool it is about to use, such as a command. The tool is never
held. `automations_create` lists the keys and their fields.

To run when a command first fails, set `trigger.type` to `check`, give a `command`, and name its project as
`trigger.target` with a `project:` reference. To check something outside the folder of a project, such as a server
over SSH, name an agent of your user as `agent:` instead: the command then runs as that agent would, on its image,
with the addresses its profile may reach and the secrets it can use, each as its token in the command. Say in
`explanation` what the command does in plain words, as the user approves on it. Set `everyMinutes` to the interval or
to 0 for manual checks. Use `{output}` in the action's text for the last 4,000 characters the command prints, with its
errors, closed with the exit code. The owner approves a check supplied by an agent. The check can trigger the action
again after a pass. Once approved, `automations_run` runs the command by hand, outside an hourly or daily limit, and
`automations_read` gives what it printed and its exit code under `lastCheck`.

To send to another chat, give its inbox id under `action.input.to`. To wait for words in another chat, give its inbox
id under `trigger.source`. The automation stays in this chat. Work beyond this chat shows Needs you until the user
who owns the agent approves the current definition. A change to what it does, where, or how often asks again.

To set one up in another chat of your user, give that inbox id as `chat` to any of these tools. The automation then
stands, listens and sends in that chat, which shows who made it. It waits there until your user approves it, so say so.
In a chat you are not in, you see only the automations you made.

Does the work need an outside service? Name each one under `integrations`: `integration:` with its account from
`integrations_index`, or `integration_proposal:` with the id of one you proposed, each with an empty object. A run does
not start while one has no sign-in. Changes at a service ask its owner first, unless the owner allows them all for this
automation: only they can choose that.
