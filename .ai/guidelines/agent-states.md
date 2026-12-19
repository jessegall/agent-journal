# An agent's behaviour lives in its states

- What an agent has to do next, how far along it is and what it still waits on lives in a state on its stack. A state keeps its own values (a count, a list, a step, a flag) as its data and changes them itself when it hears a hook call or a fact. Its own values are properties, never constructor parameters.
- No column, table, listener or service outside the stack keeps a count, flag or list for a state, and nothing outside a state works one out for it. One builder makes every state from its saved values; there are no state factories.
- A fact reaches every active stack that holds a state listening for it; nothing addresses or tells stacks a fact.
- A state or behavior answers a hook through a method marked `#[Hook(HookType::ToolRequested)]`; the stack walk finds it by the attribute, never by its name (`HookAttributeValidator`, `php tools/refactor hook-attributes --apply`).
- A state's methods are laid out in order: constructor, reference makers and own answers unmarked, then Lifecycle (`onEnter`, `onExit`), Hooks (the `#[Hook]` methods), Events (the `on...` methods taking one event), Internals (private and protected); a state whose methods all belong in one section has no divider; `StateSectionValidator` lists every fault and `php tools/refactor state-sections --apply` sorts them.
- Nothing outside a state tells, reminds or steers an agent: text the journal gives an agent at a session start, after a compaction or on any hook call is the answer of a state on its stack that answers that hook type, never of a handler, pipe, listener or service.
- An architecture test fails on a state handed a worked-out flag, count or list.

## A root holds its core and pushes a small state per piece of work

- A root state holds only what always applies to its subject, such as the start of an agent or the access its profile
  gives. Each piece of work with a life of its own is a small state the root, or another state, pushes for it: a
  `ReplyToMessageState` per message that needs an answer, a `WaitingState` per wait, a `ValidateChangesState` from an edit
  until its checks pass. It keeps the values of that one piece and leaves when the piece is done.
- One state per piece of work, never one state that branches on which piece is active. A state that would keep a list of
  pieces with their progress pushes a child per piece instead.
- Only a state pushes a child, and only a state keeps progress. No job, listener, behavior or service decides what an
  agent owes or pushes a state for it: a fact reaches the stack, and the state that hears it pushes the child.
- A child that must exist at most once per subject declares its key in its attribute:
  `#[State(Actor::class, 'agents.reply', uniqueBy: new Some(['inboxId', 'messageNumber']))]`. Pushing it again while one is active
  hands the new values to the active one through `combine()`, and never starts a second one.
- The stack is a plain stack: every pushed state lands on top, and a hook or a fact goes from the top to the bottom until
  a state allows or refuses it. So the newest work answers first, also before an agent's wait that started earlier. No
  state takes another place.
- A state that pushes a child while it answers a hook yields `StartWithHook`: the child enters at once and answers that
  same hook call, before the walk goes on.
- An effect that only holds when the agent is shown the answer, such as letting go of a notice and marking its message
  read, is yielded as `OnDelivery`: it runs only when the answer it belongs to is the one the walk chose. A refused call
  shows the agent only the refusal, so its notices stay held.
- A write whose state must not count it as done when it fails is yielded in an `AtomicCommandBatch`: it runs in the
  transaction of the hook, and a failure undoes the state with it.
- A state that finished stays silent until it leaves. Children leave before their parents, so a parent with work still
  open beneath it stays.

## Behaviors belong to their state

- A state declares its reusable receivers in `behaviors()`. Return a list of fresh named behaviors in call order. A state may choose a different list on each call.
- A behavior may hold readonly settings and a reference back to its owner. Only the state keeps progress. Only the stack asks whether a state is finished.
- A behavior may answer hooks, facts and lifecycle steps. Its effects belong to its owner's frame. Only an owning state can push a frame.
- Each reached frame calls its state first, then its behaviors in list order. All selected receivers of the frame answer before the walk stops on its first allow or deny.
- A state declares itself with one attribute: `#[State(Actor::class, 'tasks.root', isRoot: true)]` for the root every actor of the type starts with, `#[State(Actor::class, 'agents.waiting')]` for any other. A domain has one root state per actor type; a second one is refused. A root that needs another state beside it for good yields it from `onEnter()`.
- An exception to a rule of a state lower on the stack is a state pushed above it that answers first: a waiting agent's `WaitingState` allows the stop a root state would refuse, and leaves when the wait ends.

## What a profile lets its agent do

- What an agent on a profile may use and where it may edit is enforced by the Profiles domain's root state, on every hook call, from the profile as it is then. A changed profile holds from the next tool call on. The checks that must pass before it stops are kept by a `ValidateChangesState` the root pushes at the first edit, which leaves once they pass.
- Only the profile says it. No other state, tool, driver or page asks which profile an agent is on to allow or refuse something.
- A refusal names what is allowed and what to do instead. An agent it keeps refusing to let stop is let go after a fixed number of refusals, and the profile's owner is notified.
- A part of the journal that brings an agent of its own puts it on a hidden profile: `AddHiddenProfileAgentCommand` with a key
  and the values of this version, sent with each new agent. No list, page, search or tool offers a hidden profile, and
  nobody changes one by hand.
- The journal tools an agent cannot work without, such as reading and answering messages, are allowed on every profile.
