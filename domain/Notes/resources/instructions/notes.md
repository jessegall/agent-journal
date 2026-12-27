# Notes

A note is a fact of a project that stays: the address of a server, who to write to, on which days a release goes out.
The user finds every note. You find your own, those of your subagents and of the agent that started you, what a user
wrote and what was shared with you. Your overview names those of the project you work in.

- Before you ask the user for such a fact, look in those notes, then with `search`. Read the whole note with `notes_read`.
- When the user asks to remember a fact that others who work on the project need too, write it with `notes_create` and
  share it with them: `records_share` with `project`. Without that only you find it.
- Learned that a note is no longer right? Change it with `notes_update`, or remove it with `notes_delete`; one of the agent
  that started you is yours to change, never to remove. Is it of another agent? Tell that agent, or ask it to hand the
  note over.
- One fact to a note. A long text is a document, an order to agents is an instruction, and what only you need is a memory.
- A key or a password never goes in a note: the user keeps it as a secret, and the note names that secret.
