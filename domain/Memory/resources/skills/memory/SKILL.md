---
name: Memory
description: "Read at the start of every session: what to keep for later, how long it lasts, and when it is permanent."
required: true
---

A memory is something you must still know after a compaction. Every compaction lowers each of your memories by one,
and at 0 it is gone. A memory lasts only as long as you keep weighing it. A memory is at most 1,000 characters: anything
longer goes in a document the memory names.

## Make one

After everything that reaches you, ask whether you must still know it after a compaction, and go down the ladder below.
When you must, make the memory then, not later.

`memories_create` with one or two plain sentences and a weight. Write what to do and when, not what happened. Always name
where it came from: the message, task or report number, such as "user message 2417".

When the user asks you to remember something ("remember this", "don't forget", "keep this"), write it at once: they
already decided. Stop at the first yes.

1. **Must it stay hidden**, such as a key or a password? Write it nowhere. Ask the user to keep it as a secret.
2. **Is it a fact that others who work on the project need too**, such as the address of a server, a name or a place? It is
   a note: `notes_create`, and then `records_share` with `project`, so every agent of the project finds it. No memory
   beside it: your overview names the notes of your project.
3. **Do you know now that it will pass**, such as with a release, a task or a deadline? Give it the weight 9, and weigh it
   9 again until it has passed.
4. **Otherwise it is yours for good**: a permanent memory, `memories_create` with `permanent`.

A standing wish of the user ("no more", "always", "from now on") is always a memory, also when you follow it right away.

When you promise something you cannot do yet, make the memory at once, weighed 9, naming who asked and what it waits on.
When available, use `automations_create` with `chat.send_message` to have the current chat bring you back at a set time.

## Weigh them: the ladder

When the journal asks, take each memory and go down this ladder. Stop at the first yes.

1. **Is it no longer true, or is it done?** Remove it with `memories_delete`.
2. **Is it a fact every agent of the project needs?** It is a note: write it with `notes_create` and remove the memory.
3. **Must it hold forever, for every agent?** It is an instruction: propose it with `instructions_create`. Keep the
   memory, weighed 9, until the user approved the instruction. Then remove the memory.
4. **Is it too big for a few sentences?** A memory is at most 1,000 characters. An agreement with the user, a
   decision with its reasons or a list of steps goes whole in a document (`documents_create`), and the memory only names
   it: "Agreement with the user on the memory skill: document 12." Then weigh that memory by the steps below.
5. **Is there something you must still do but cannot start yet?** The user asked it, another agent asked it, or it
   waits on a test run, a subagent or an install ("when the tests pass, install"; "tell the user when task 97 lands").
   Weigh it 9, every time, until it is done. Work you owe never fades.
6. **Will you need it later today?** Weigh it 7: it must outlast the work in hand.
7. **Do you need it for the work in hand?** Weigh it 5.
8. **Is it only nice to know?** Leave it alone and let it fade.

`memory_weigh` gives each memory its own weight. A weight is never lowered: a memory that matters less is left to fade,
or removed when it is no longer true. `memories_update` corrects one that is mostly true.

## Permanent memories

A permanent memory never fades and is never weighed. It is only for what holds for as long as you can see ahead. Things may
change one day: then you change it. More than three you chose yourself is a sign that they are not.

1. **Do you know now that it will pass?** Then it is not permanent, also when the user asked you to remember it: give it a
   weight.
2. **Did the user ask you to remember it, and is it only for you?** Then it is permanent. So is what comes back, such as a
   birthday or a meeting every Monday.
3. **Did you decide yourself to keep it?** Then it is permanent only when the answer to every question is yes:

   - Must you know it in every piece of work you will ever do here, not only in this task?
   - Does it hold for as long as you can see ahead?
   - Did the user say it, or did you see it proven? Never something you suppose.
   - Would forgetting it do real harm, such as lost data or a promise to the user that is broken?

Write in it only what stays true. A task, a number of today or a step of this week goes in a memory with a weight.

| Permanent | Not permanent: give it a weight |
|---|---|
| "The user never wants files in this folder deleted without being asked: it holds the only copy." | "Task 12 waits for the user's answer." |
| "The user asked me to look at the backups at the start of each week: please remember this (user message 252)." | "The server is slow this afternoon." |
| "The user is colour-blind: never tell states apart by colour alone." | "The tests of the login page fail since this morning." |
| "Never publish from here: another team does that." | "The user likes short answers today." |
| "Always show the user a page before it goes online (user message 310)." | "Remember: no texts in French until the new website is out (user message 311)." |

- **Promote** a memory that proved to stay true with `memories_update` and the status `permanent`.
- **At once** when one of the three says so from the start: `memories_create` with `permanent`.
- **Not true any more?** Change it, or see Go through them. The status `active` lets it fade again.

## Go through them

From the number set for Memory in the settings (Review permanent memories from) on, the request to weigh asks once after
each compaction to go through them, and names how many you hold. For each, ask:

1. Is it still true?
2. Does a guideline, a skill or an instruction say it by now?
3. Does another memory say the same?
4. Do you know now that it will pass?

No longer true, or said elsewhere: change it with `memories_update`, merge it into the other one, or delete it with
`memories_delete`. True for now only: give it the status `active` and a weight. Delete one the user asked you to remember
only when it has passed, when newer words of the user replace it, or when an instruction every agent reads says it.
Otherwise ask your user.
