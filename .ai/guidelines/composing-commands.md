# One action, one command that reads as the whole story

- What a user or an agent does is one command. Its handler yields the small commands that each do one thing, in order, in one transaction, so the whole action reads top to bottom in one file and rolls back as a whole. `DispatchSubagentHandler` is the model: it yields `StartAgentCommand`, `OpenInboxCommand` and `SendMessageCommand`, and that is all a dispatch is.
- Reuse what exists. A step that an existing command already does is that command, yielded; a new small command is written only for a step nothing does yet, and it stays small enough to be reused.
- Never scatter one action over listeners, jobs, services and states that a reader has to hunt down. A listener or a state is for something that reacts to a fact later, not for the next step of the same action.
- Build the bare bones first. Leave out permissions, grants, limits, reservations, reuse switches and other policy until they are asked for: each can be added later as one more yielded command or one more check, and building them in up front makes the design messy before it works. Giving an agent a project is mounting a folder into its container; anything more waits until it is needed.
- When a simpler composing command replaces a scattered path, the scattered path is removed in the same change, with everything that only existed to serve it.

## How a composing handler is written

- The handler returns a `Generator`. `yield new XCommand(...)` runs a child whose result it does not need, inside the parent's transaction. A child whose result it uses runs through `Child::run`, which gives the result typed as an `Option` of the child command's result: `$agentId = (yield from Child::run(new StartAgentCommand($start)))->get();`, and `return (yield from Child::run(new XCommand(...)))->get();` hands it on. Type the handler `@return Generator<int, Child|Other, mixed, Result>`.
- The bus gives every caller an `Option`: `Some` of a handler's value, `None` when the handler returns nothing, and an `Option` a handler returns itself passed on as it is. A caller reads it with `->get()` when the command always has a value, and handles the empty case otherwise. A handler never returns `null`: one whose value can be missing returns an `Option` of its command's result type. Each command declares its result in `@extends <Base>Command<TResult>`; `php artisan commands:types` writes it from the handler, and `CommandResultTypesTest` fails on a command without one or a result that holds `null`.
- A child is yielded only in `handle`, never in a private method of the handler: `handle` reads as the list of steps, and a private method only does work of its own. A step that needs a child is lifted into `handle`.
- Mark the handler `#[AtomicChildren('<why the children belong to this action>')]`, so its children commit or roll back with it.
- A child uses its parent's transaction. A child marked `#[ReadsOneSnapshot]` requires the parent to open a snapshot. A child with no snapshot requirement can run in either isolation.
- A command that only another action runs is child-only: it carries no `#[Authorize]` and no `#[Entry]`, and its doc comment says which action runs it ("only the move that numbered the output runs it"). `EndActorInboxParticipationCommand` and `ApproveProvenReaderCommand` are examples.
- A command carries ids, value classes and `list<...>` of them, never a map and never an Eloquent model: pass `ActorReference`, `RecordIdentity` or a Dto, and let the child load and lock its own row.
- A handler never injects another handler or calls one through the bus: the step is a yielded child. A service that ran several commands in a row becomes the handler that yields them.
- A fact that must wait for the commit defers itself: `yield new TaskRunClaimed(...)->afterCommit()`.
- Every new child command has its own test under `tests/Commands`, and the composing command's test proves the whole action, its children's effects included.
