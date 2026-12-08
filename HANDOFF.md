# Handoff: plan 107 "doc 259 remainders"

Read this whole file first, then make a memory of how to continue (see the last section). Keep this file until
every task of plan 107 is done; only then delete it, in a commit of its own.

## What this is

Plan 107 holds everything that is left of doc 259 (revision 82, "Reading records") and of doc 268 section 65. It
has 5 phases (615 to 619) and 30 tasks (5220 to 5249). Each task is one architecture rule. Its brief names the rule,
the test in `tests/Architecture` that holds it (or says the test must be written first, with a fixture), the
findings as of 2026-12-08, how to fix them, and when the task is done. When every task is done, doc 259 is done.

Read the plan with `journal plan show 107` and a task with `journal task show <n>`.

## The owner's rules for this work

- No task waits on another, and none is ever blocked (owner 63675, 63683). Every task is marked waits-on-nothing.
  Take any task in any order.
- Test once per task, at its end, never while working on it. When a task is done, run its rule's test and
  `composer test:affected` for the files it changed, then rerun only the failed tests by name until they pass. This
  replaces the earlier batches of 50. You may always run an architecture test to see what it still finds
  (owner 63679).
- Create a new task for new work you find, so the journal does not hand you other work (owner 63676).
- Do the plan's work yourself or with workers. Each brief is written so that it can be worked on its own.

## The rules that decide every read (owner 63655, 63689, 63691; question 136)

1. A model has at most one resolver, its model resolver (`extends ModelResolver`). Only a model that implements
   `App\Models\Support\Contracts\RootModel` has one. A root is a record worth querying on its own. AgentSession stays
   a root although it belongs to an agent.
2. No class outside an Http folder is a selection resolver (an `AbstractResolver` that builds itself with
   `ResolverFactory::build` or `readersFor`). A page data resolver under Http may select whatever its page needs.
3. A read uses the first of these that fits:
   - a relationship of a record the class holds;
   - a model method that returns an Option;
   - a resolver property on the handler, state, page or tool;
   - a static read by id (`one`, `option`, `collection`, `->locked()`).
   A change is the command that makes it.

## What was done on 2026-12-08 (branch version-6)

- `ModelReadTest` now fails on a resolver of a child, a second resolver of a model, and a selection resolver
  outside Http (commits 14febe46fc, 41f980d4ca, f1c7222181).
- 17 child models lost the RootModel marker (3d23c8d992). TurnDispatch, PermissionRevocation and ProfileDraft got
  it back (c885d9f1a8), because each is queried on its own.
- 13 commits that had added 23 selection resolvers were reverted (7eedc7c3a2). Do not write selection resolvers
  again.
- Tasks 5159, 5197, 5216 and 5219 were cancelled into this plan.

## How to run things

- Tests run only in Docker. Before a run, write one line to `.claude/hooks/phase-end.reason` with the Write tool
  (the shell is refused). Then run
  `sh tools/container-run.sh queue -- php -d memory_limit=4G artisan test <paths>`.
- If Docker is down, run `orb start`.
- Read a command's stored output with `journal output read <n>`, never by running it again.

## Make a memory now, delete this file when the plan is done

1. Run `journal memory make --weight 9 "<how to continue>"` (400 characters at most). Say: plan 107 holds what is
   left of doc 259, one rule per task, no task waits on another, test once at the end of each task, no selection resolvers
   outside Http, one resolver per root model.
2. Keep this file while the plan runs. When every task of plan 107 is done (`journal plan show 107`), delete it with
   `git rm HANDOFF.md` and commit that on its own, with a message saying plan 107 is finished.
