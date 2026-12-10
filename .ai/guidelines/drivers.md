# Drivers declare what differs between them

- Both drivers run headless: Claude Code with `--print`, Codex with `exec`.
- No code asks which driver it runs on: no driver key, label, hook protocol or class is compared, matched or tested with instanceof outside that driver's own folder. What differs between drivers is declared by each driver (its adapter or capabilities) and asked of it. `DriverIdentityChecksTest` fails on such a check.

## Transcripts and how full a context is

- A transcript is only ever read from its end: its last lines, at most a bounded number of bytes (the hook relay reads
  the last 100 lines of at most its last 256 KB). Never read, scan or search a whole transcript, in a script, a reader
  or a test.
- How full an agent's context is comes from what the program itself reports, never from a table of models: the window
  is the user's own setting, up to the model's maximum. Claude reports it only to its status line, whose script in the
  agent image keeps the percent and the window per session for the hook relay; Codex reports its window in its token
  counts. A run where the program reports nothing has no context percent, and a state then skips its context marks.
