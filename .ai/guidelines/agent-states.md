# An agent's behaviour lives in its states

- What an agent has to do next, how far along it is and what it still waits on lives in a state on its stack. A state keeps its own values (a count, a list, a step, a flag) as its data and changes them itself when it hears a hook call or a fact. Its own values are properties, never constructor parameters.
- No column, table, listener or service outside the stack keeps a count, flag or list for a state, and nothing outside a state works one out for it. One builder makes every state from its saved values; there are no state factories.
- A fact reaches every active stack that holds a state listening for it; nothing addresses or tells stacks a fact.
- A state or behavior answers a hook through a method marked `#[Hook(HookType::ToolRequested)]`; the stack walk finds it by the attribute, never by its name (`HookAttributeValidator`, `php tools/refactor hook-attributes --apply`).
- A state's methods are laid out in order: constructor, reference makers and own answers unmarked, then Lifecycle (`onEnter`, `onExit`), Hooks (the `#[Hook]` methods), Events (the `on...` methods taking one event), Internals (private and protected); a state whose methods all belong in one section has no divider; `StateSectionValidator` lists every fault and `php tools/refactor state-sections --apply` sorts them.
- Nothing outside a state tells, reminds or steers an agent: text the journal gives an agent at a session start, after a compaction or on any hook call is the answer of a state on its stack that answers that hook type, never of a handler, pipe, listener or service.
- An architecture test fails on a state handed a worked-out flag, count or list.

## Behaviors belong to their state

- A state declares its reusable receivers in `behaviors()`. Return a list of fresh named behaviors in call order. A state may choose a different list on each call.
- A behavior may hold readonly settings and a reference back to its owner. Only the state keeps progress. Only the stack asks whether a state is finished.
- A behavior may answer hooks, facts and lifecycle steps. Its effects belong to its owner's frame. Only an owning state can push a frame.
- Each reached frame calls its state first, then its behaviors in list order. All selected receivers of the frame answer before the walk stops on its first allow or deny.
- A state declares itself with one attribute: `#[State(Actor::class, 'tasks.root', isRoot: true)]` for the root every actor of the type starts with, `#[State(Actor::class, 'agents.waiting')]` for any other. A domain has one root state per actor type; a second one is refused. A root that needs another state beside it for good yields it from `onEnter()`.
- An exception to a rule of a state lower on the stack is a state pushed above it that answers first: a waiting agent's `WaitingState` allows the stop a root state would refuse, and leaves when the wait ends.

## What a profile lets its agent do

- What an agent on a profile may use, where it may edit and which checks must pass before it stops is enforced by the Profiles domain's root state, on every hook call, from the profile as it is then. A changed profile holds from the next tool call on.
- Only the profile says it. No other state, tool, driver or page asks which profile an agent is on to allow or refuse something.
- A refusal names what is allowed and what to do instead. An agent it keeps refusing to let stop is let go after a fixed number of refusals, and the profile's owner is notified.
- A part of the journal that brings an agent of its own gives it a hidden profile: `CreateHiddenProfileCommand` with a key
  and the values of this version, sent again with each use. No list, page, search or tool offers a hidden profile, and
  nobody changes one by hand.
- The journal tools an agent cannot work without, such as reading and answering messages, are allowed on every profile.
