# One action, one command that reads as the whole story

- What a user or an agent does is one command. Its handler yields the small commands that each do one thing, in order, in one transaction, so the whole action reads top to bottom in one file and rolls back as a whole. `DispatchSubagentHandler` is the model: it yields `StartAgentCommand`, `OpenInboxCommand` and `SendMessageCommand`, and that is all a dispatch is.
- Reuse what exists. A step that an existing command already does is that command, yielded; a new small command is written only for a step nothing does yet, and it stays small enough to be reused.
- Never scatter one action over listeners, jobs, services and states that a reader has to hunt down. A listener or a state is for something that reacts to a fact later, not for the next step of the same action.
- Build the bare bones first. Leave out permissions, grants, limits, reservations, reuse switches and other policy until they are asked for: each can be added later as one more yielded command or one more check, and building them in up front makes the design messy before it works. Giving an agent a project is mounting a folder into its container; anything more waits until it is needed.
- When a simpler composing command replaces a scattered path, the scattered path is removed in the same change, with everything that only existed to serve it.

## How a composing handler is written

- The handler returns a `Generator`: `yield new XCommand(...)` runs the child inside the parent's transaction, and `return yield new XCommand(...)` hands on the child's result. Type it `@return Generator<int, Child|Other, ChildResult, Result>`.
- Mark the handler `#[AtomicChildren('<why the children belong to this action>')]`, so its children commit or roll back with it.
- A child joins the parent's transaction only when both run at the same isolation: a `#[RepeatableRead]` child under a read committed parent, or the other way round, is refused. Give the child the parent's isolation, or keep that step out of the action.
- A command that only another action runs is child-only: it carries no `#[Authorize]` and no `#[Entry]`, and its doc comment says which action runs it ("only the move that numbered the output runs it"). `EndActorInboxParticipationCommand` and `ApproveProvenReaderCommand` are examples.
- A command carries ids, value classes and `list<...>` of them, never a map and never an Eloquent model: pass `ActorReference`, `RecordIdentity` or a Dto, and let the child load and lock its own row.
- A handler never injects another handler or calls one through the bus: the step is a yielded child. A service that ran several commands in a row becomes the handler that yields them.
- A fact that must wait for the commit defers itself: `yield new TaskRunClaimed(...)->afterCommit()`.
- Every new child command has its own test under `tests/Commands`, and the composing command's test proves the whole action, its children's effects included.
