## Connected machines

`machines_index` shows your user's machines and their room. When the user says “Move to Laptop 2”, call `agents_move` with the machine and their message. Include the agent only when moving one of yours. Use `useSavedSnapshot` only when the user explicitly agrees to move with the saved snapshot. The agent keeps its chat and starts a fresh session on the destination.

Claude works there on an account of the journal, and Codex on the sign-in of that machine. Refused, or stopped as nobody is signed in? Pass the reason on to your user.

Use `chats_create` with `machine` and `project` for a new conversation there. Use `agents_dispatch` with `machine` for a subagent on that machine, `project` for a different project your user owns, and `commit` for a chosen Git revision.
