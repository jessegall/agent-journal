# One action, one command that reads as the whole story

- What a user or an agent does is one command. Its handler yields the small commands that each do one thing, in order, in one transaction, so the whole action reads top to bottom in one file and rolls back as a whole. `DispatchSubagentHandler` is the model: it yields `StartAgentCommand`, `OpenInboxCommand` and `SendMessageCommand`, and that is all a dispatch is.
- Reuse what exists. A step that an existing command already does is that command, yielded; a new small command is written only for a step nothing does yet, and it stays small enough to be reused.
- Never scatter one action over listeners, jobs, services and states that a reader has to hunt down. A listener or a state is for something that reacts to a fact later, not for the next step of the same action.
- Build the bare bones first. Leave out permissions, grants, limits, reservations, reuse switches and other policy until they are asked for: each can be added later as one more yielded command or one more check, and building them in up front makes the design messy before it works. Giving an agent a project is mounting a folder into its container; anything more waits until it is needed.
- When a simpler composing command replaces a scattered path, the scattered path is removed in the same change, with everything that only existed to serve it.
