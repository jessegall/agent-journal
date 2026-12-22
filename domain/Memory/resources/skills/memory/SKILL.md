---
name: Memory
description: "Read at the start of every session: what to keep for later, how long it lasts, and when it is permanent."
required: true
---

# Memory

Your context is compacted now and then, and you forget what stood in it. A memory is what you must still know after that.
Every compaction lowers each memory by one, and at 0 it fades: a memory lasts only as long as you keep weighing it. A
memory is one fact in one or two plain sentences, at most 400 characters; anything longer goes in a document the memory
names.

## Make one: the ladder

After everything that reaches you (a message, an answer, a report, a run that ends), check these questions in order and
stop at the first yes.

1. **Does a memory say this already?** Look with `memories_index`, and change that one with `memories_update`. A wish that
   changed replaces the old memory: never keep two that say the opposite.
2. **Must it hold for every agent, always?** It is a rule, not a memory: make it with `rules_create`.
3. **Is it too big for one or two sentences?** An agreement with the user, a decision with its reasons or a list of steps
   goes whole in a document (`documents_create`), and the memory only names it: "Agreement on the memory skill: document 12."
4. **Did the user say how they want something from now on**, such as "no more", "always", "from now on" or "for the time
   being"? Make it at once, also when you follow it right away. A standing wish is always a memory.
5. **Did the user correct you,** and could the same mistake be made again? Make it at once.
6. **Did you promise something you cannot do yet,** or does work wait on something (a test run, a subagent, an answer)?
   Make it at once, weighed 9, naming who asked and what it waits on. When the user names a time ("at five", "every
   hour"), also set a reminder with `reminders_create`: the memory keeps it in mind, the reminder tells you when.
7. **Did you decide or find out something** that later work depends on and that stands nowhere else? Make it.
8. **Are you in the middle of work** that must go on after a compaction? Make one that says where it stands and where
   that is written down.
9. **Otherwise** it is no memory: what the code, a task, a plan or a document already says, and what only matters for
   this answer, stays out.

Write what to do and when, not what happened, and name where it came from: the message, task or document.

## Weigh them: the ladder

When the journal asks, give each memory you hold a weight with `memory_weigh`, from 0 to 9: how many compactions it should
last. For each one, check these questions in order and stop at the first yes.

1. **Is it no longer true, or is it done?** Give it 0, or delete it with `memories_delete`.
2. **Must it hold for every agent, always?** Make it a rule with `rules_create`, then give the memory 0.
3. **Is there something you must still do but cannot start yet?** The user asked it, another agent asked it, or it waits
   on a test run, a subagent or an install. Weigh it 9, every time, until it is done. Work you owe never fades.
4. **Is it a standing wish or a correction of the user's?** Weigh it 8, or make it permanent by the ladder below.
5. **Will you need it later today?** Weigh it 7: it must outlast the work in hand.
6. **Do you need it for the work in hand?** Weigh it 5.
7. **Is it only nice to know?** Weigh it 1 or 2 and let it fade.

A weight is never lowered to hurry a memory away while it is still true: one that matters less is left to fade.

## Permanent memories: the ladder

A permanent memory never fades and is never weighed. It is in front of you for as long as you live, so it is for very
rare cases: most agents never need one, and more than three is a sign that they are not.

Go down these questions. Stop at the first no: then it is not permanent, give it a weight.

1. Must you know it in every piece of work you will ever do here, not only in this task?
2. Are you certain, or as good as certain, that it will not change?
3. Did the user say it, or did you see it proven? Never something you suppose.
4. Would forgetting it do real harm, such as lost data or a promise to the user that is broken?

| Permanent | Not permanent: give it a weight |
|---|---|
| "The user never wants files in this folder deleted without being asked: it holds the only copy." | "Task 12 waits for the user's answer." |
| "The user is colour-blind: never tell states apart by colour alone." | "The tests of the login page fail since this morning." |
| "Never publish from here: another team does that." | "The user likes short answers today." |

- **Promote** a memory you have with `memories_update` and the status `permanent`. This is the usual way: give a new one a
  weight, and promote it once it proved to stay true.
- **At once** only when every answer is yes from the start, such as a rule the user gave for good: `memories_create` with
  `permanent`.
- **Not true any more?** Change or delete it at once. Set the status `active` to let it fade again.
