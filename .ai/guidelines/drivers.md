# Drivers

- An agent belongs to the journal: its name, memories, tasks and chats are its own, never of the driver or the session it runs on.
  Another driver can take over at any moment. No table, name or text ties the two together.
- A page names a driver only where you choose one or sign in to it.
- What differs between drivers is declared by each driver and asked of it. No code outside a driver's own folder compares a driver's
  key, label or class.

## Classes and keys

- A provider is a class on `AccountProvider`, such as `ClaudeAccountProvider`, read through `AccountProviderRegistry`. A driver is named by its
  class, such as `Claude\StreamJsonDriver`. A key is written once, in the class itself, and used only in the database and on
  the wire.
- The models and efforts of a provider are enums of its own. A model is named without a version where the driver picks the newest.

## Running

- An agent the journal runs works without a screen: Claude Code with `--print`, Codex through its app server. Its turns run in one
  container of its own, which outlives them. A new image, account or folder gives it a new one, and it stops when the agent
  goes offline.
- A terminal on the journal's page runs in a container of its own. One on someone's machine runs their own driver in the folder
  they are in, with the journal's instructions and tools beside it.
- A subagent of an agent on someone's machine runs there too, headless, on its provider's headless driver, in its own
  worktree when it may change files. Where an agent works comes from its run and its account, never from its driver alone:
  a run in a terminal of the user's machine, and an agent on a local account, work on that machine.
- Each driver declares the ways it can be woken in a terminal, and the user chooses one.

## Transcripts and context

- A transcript is read only from its end, and at most a fixed number of bytes. Never read or search a whole one.
- How full the context of an agent is comes from what the driver reports, never from a list of models. Where a driver reports nothing,
  there is no percent.
