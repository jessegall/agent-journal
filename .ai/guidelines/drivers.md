# Drivers declare what differs between them

- An agent is the journal's own: its name, number, memories, tasks and chats belong to it, never to the program it runs on
  or to that program's session. A driver only works for it at the moment, and another one can take over. No table, name or
  text ties an agent to a program or a session id, and no text of a page names a program, except where the user chooses
  one or signs in to it.
- An agent the journal runs itself runs headless: Claude Code with `--print`, Codex with `exec`. The same agent can also work
  in a terminal, where the user starts the program in their own shell or on the journal's page.
- How a program in a terminal is woken for new work differs: typing into it, a channel of the program, or a hook in the
  background. Each driver declares the ways it has, and the user chooses one in the terminal's settings. Nothing outside the
  driver picks a way by the program's name.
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

- A driver is named by its class everywhere in code (`StreamJsonDriver::class`, `Claude\TerminalDriver::class`), never by
  a key written or built (`'claude.stream-json'`, `$program.'.terminal'`). Its key is written once, in its own static
  `key()`, and stored only in the `agents`, `driver_runs` and `agent_sessions` tables through `DriverCast`; a resource
  sends it out through `DriverKeyTransformer`, and a value sent over the wire asks the driver (`StreamJsonDriver::key()`).
  A provider names its agent and terminal drivers (`agentDriver()`, `terminalDriver()`). `DriverKeyValidator` flags a key
  written elsewhere; `php tools/refactor driver-classes --apply` moves them (`--list` keeps the key at wire places).
- Each provider's models and efforts are an enum of its own (`Claude\Model`, `Claude\Effort`, `Codex\Model`,
  `Codex\Effort`) implementing `DriverModel` or `DriverEffort`; a model is named without a version where the program
  picks the newest (sonnet, opus), otherwise by its full name. A driver names its provider (`provider()`), so an agent's
  `model` and `effort` columns read back as its provider's cases (`DriverModelCast`, `DriverEffortCast`), and a name the
  provider does not offer is refused (`modelOf`, `effortOf`). Data from outside carries the plain names.

## An agent's container

- An agent's turns run in one container of its own (`journal-agent-<actor>`), each turn through `docker exec`, so a
  command it starts in the background outlives the turn. The container is made anew when a turn needs another image,
  account or folder, and stops only when its actor goes offline (`StopOfflineAgentContainer`).
- A terminal on the journal's page runs in a container of its own. A terminal on a user's machine runs no container: the
  program there is the user's own, started in the folder they are in, with the journal's instructions and tools beside it.
- A container's environment is an `EnvironmentVariableBag` of `EnvironmentVariable`s, never an array of names and values
  (owner 87694): code takes and passes the bag, builds it with
  `new EnvironmentVariableBag()->with('MODE', 'pack')`, adds one with `merge()` and reads a variable with
  `valueOf()`. Only Docker's own request turns it into its `NAME=value` entries (`entries()`). A process's environment,
  such as a test's script, stays an array (`EnvironmentArrayValidator`, `php tools/refactor environment-bags --apply`).

