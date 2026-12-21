# What an agent does next lives in its states

## Where it stands

- What an agent owes, how far it is and what it waits for is a state on its stack, with its values as its own data. No column,
  table, listener or service keeps a count, a flag or a list for a state, and no state is handed one that was worked out.
- Only a state tells, reminds, refuses or steers an agent, as its answer to a hook call.
- A domain declares one root state per kind of actor: `#[State(Actor::class, 'tasks.root', isRoot: true)]`. It holds only what always
  applies.

## One small state per piece of work

- Each piece of work with a life of its own is a state that the root or another state pushes: a `ReplyToMessageState` per message, a
  `WaitingState` per wait, a `ValidateChangesState` from an edit until its checks pass. It leaves when its piece is done. Never one
  state with a list of pieces.
- Only a state pushes a state. A fact reaches every stack, and the state that hears it pushes the child.
- One that may exist once per subject says so: `uniqueBy: new Some(['inboxId', 'messageNumber'])`. Pushing it again gives the new values to
  `combine()`.
- The newest state is on top and answers first, until one allows or refuses the call. An exception to a rule of a lower
  state is therefore a state pushed above it.

## The start of a session

- An agent that starts, or whose context was compacted, gets one line: read the overview with `overview_read`. Its tools are held until
  it did. Nothing else of the journal is injected, as a driver cuts a long start text off.
- What an agent has to know then is an `OverviewSection` a domain lists in its `extensions`: a heading and its lines, none when there is
  nothing. The memories, tasks, rules, projects and required skills each are one.

## Writing one

- It answers a hook in a method marked `#[Hook(HookType::ToolRequested)]`, and an event in a method `on...` that takes it.
- What it pushes while it answers is yielded as `StartWithHook` when it has to answer the same call. What holds only once the agent
  saw the answer is yielded as `OnDelivery`. A write that must not count when it fails goes in an `AtomicCommandBatch`.
- What several states share is a behavior, listed in `behaviors()`. It keeps no progress; its state does.
- It may yield a command of a domain its own domain requires.
- A finished state is silent until it leaves. Children leave before their parents.

## Profiles

- Only the Profiles root state allows or refuses what an agent may use and edit, from its profile as it is at that moment.
- A refusal says what is allowed and what to do instead. An agent that keeps being held at a stop is let go after a fixed number, and
  the owner of the profile is told.
- A part of the journal with an agent of its own puts it on a hidden profile with `AddHiddenProfileAgentCommand`. No list, page or tool
  shows one.
- Reading and answering messages is allowed on every profile.
