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

## Providers and drivers are classes, keys only in the database

- Each account provider is a class extending `App\Engine\Drivers\Accounts\Providers\AccountProvider` (`ClaudeAccountProvider`,
  `CodexAccountProvider`), never a case of an enum: the set stays open. A provider declares its key, label, mark, agent
  driver, models, efforts, sign-ins, login command and paths.
- Providers are listed by class in the drivers' service provider (`PROVIDERS`, keyed by each class's `KEY`) and read
  through `AccountProviderRegistry` (`of`, `all`, `keys`, `ofAgentDriver`).
- In code a provider is its object; only the database and the wire hold its key (`claude`, `codex`). The model column
  casts through the provider itself (`'provider' => AccountProvider::class`), a Data property through the global
  `AccountProviderCast`, and the frontend sees a string. A request validates the key with `Rule::in($providers->keys())`.
