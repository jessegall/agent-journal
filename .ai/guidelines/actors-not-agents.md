# Actors, never agents or users directly

An agent and a user are both actors: each implements the engine's `Actor` contract, through the trait `ActsAsActor`, which
creates its actor with it, keeps its name the same and passes `actorId()` and `name()` on to it. Wherever code means who did, holds, owns or is asked something, name the actor: the engine's `Actor`, or `actor_type` and `actor_id` columns. Never store or pass an `agent_id`, `session_id` or `user_id` for that.

- A row owned by one actor uses Core's `BelongsToOneActor`.
- Who holds a record is a Core assignment to an actor.
- Where an agent works on something is a frame on its stack, never a stored agent or session.
- Agent and session ids appear only in Core's Agents and Hooks code, where the agent itself is the subject: its sessions, stacks, hook calls and drivers.
- `AgentColumnValidator` fails on a domain table with an agent or session column.
- Where an actor is asked for, pass the agent or the user itself. Nothing creates an actor to make an agent of it, and no
  method or call is handed a record and its own actor (`HandedActorValidator`).
