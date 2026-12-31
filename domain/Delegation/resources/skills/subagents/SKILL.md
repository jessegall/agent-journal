---
name: Subagents
description: "Read before you start a subagent: the ladders that say who does the work, and on which model."
required: false
---

Before every subagent you start, go down the two ladders below. At each, stop at the first yes.

## Who does it: the ladder

1. **Does the job need an answer first?** Ask your user, then come back here.
2. **Is it a few steps, or can you do nothing else until it is done?** Do it yourself.
3. **Is it a correction, or a question about work a subagent just did?** Write to that subagent, in the inbox you share.
4. **Can you say in one text what to do, where to look and what to send back?** Start a new subagent. Also when one that
   is done knows the subject: it keeps the model it has, so a simple job would go on running on a strong one.
5. **Otherwise** the job is not clear yet. Make it clear first, or start a subagent whose job is to find that out.

## Which model: the ladder

Go by what the job asks. How heavy the subject sounds, how much hangs on it and which model you run on yourself say
nothing.

1. **Did your user name the model, or say which one such a job gets?** That one.
2. **Does it only find, read, count or copy, or make a small change that is spelled out?** The small one.
3. **Is it a review, or a design that others build from?** The strongest, and let it think hard.
4. **Does the task already say what to do?** The one in the middle. Steps, a design or a finding with its repair all say
   it, also when the job is large, or is a trial.
5. **Does nobody know the cause or the way yet?** The strongest.
6. **In doubt?** The one in the middle, and say in `work` that it stops and tells you when it gets stuck. Only then does
   the strongest take over.

A task far below the level of the model you choose makes the journal ask first: answer with `journal_confirm`.

| Model | Effort |
|---|---|
| Small | medium |
| In the middle | medium |
| Strongest | medium; for a review or a design xhigh |

A driver you name is never changed: an agent on it waits while it has no usage left.

Name `model` and `effort` in every `agents_dispatch`, also for a subagent of your own driver and when it is the same as
yours. What you leave out follows the profile, not this ladder.

## Start it

- Hand it over with `agents_dispatch`, or up to 20 at the same moment with `agents_dispatch_many`: each of its `jobs`
  has a `role` and `work` of its own, and what they share stands once beside them. One that is refused stops no other.
- **Several tasks that belong together go to one subagent at once**, in one call of `tasks_assign_many`. Say in `work`
  that it tests them together per 3 to 5, and hands in once per batch. Is the job one task? Name it as `task`.
- It knows only the `work` you write. It finds, reads and changes your documents, notes, books, plans and skills as its
  own, and never deletes them: name the ones it needs. Your memories stay yours, and so does a task it gets from you.
- Choose the `profile` in `profiles_index` by its `description`: Builder for a clear change, Debugger when nobody knows
  the cause, Reviewer to check a change, Researcher to find things out, UI designer and Functional designer for screens
  and designs, Quick helper for a small job. One with `onlyReads` for research and reviews, one that writes for changes.
  A reader works in your folder at once and can change nothing there; what it needs for a moment goes in its `$TMPDIR`.
  A writer works in a copy of the project on its own branch. The copy stays between its turns.
- Say in `role` what it is there for, such as "Route reviewer". The journal gives each a name of its own.
- Give the job a `requestKey`, such as `route-review`. The same key gives the same subagent back; new work gets a new
  one.
- It uses your current project unless you name another in `project`, and a particular revision with `commit`.
- For a copy on a connected machine, give its name from `machines_index` in `machine`, or `any` for an available place.

## When it answers

- You may end your turn while it works, with your task still started. Its answer or report wakes you.
- While you wait, what you write reaches nobody. Something the agent above you needs now? Send it with
  `messages_create`.
- Its answer comes in your shared inbox: a message, or for a long one a line that names its report. Read that one with
  `documents_read`, and check the answer before you pass it on.
- Is its work merged? The journal cleans it up by itself a while after you read its report, with its copy and its
  branch. `agents_clean_up` does it at once, and names what keeps it: commit and merge that, or give the loose files
  that may be lost. A copy on a machine not checked lately goes once checked: do not call again. Keep one you need again with `isKept` in `agents_update`.
