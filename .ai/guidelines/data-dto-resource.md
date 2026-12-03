# Data, Dto or Resource: where the values go decides

A Spatie value class takes its base only from where its values go. Choose it when you write the class.

- **Data**: its values leave the server or are stored and read back. That covers:
  - a page object, a `#[TypeScript]` type, an MCP tool result or a JSON response;
  - a model cast or custom cast column, a command receipt (what a handler's `handle()` returns);
  - a queued job, an event, an agent state's saved values, a file the journal writes and reads (a `Declarations` folder);
  - anything held inside one of these.
- **Resource**: a Data that stands for a model, made from it (`fromTask(Task $task)`), and only sent out, never stored and read back. A value that stands for a model but is stored stays Data.
- **Dto**: its values never leave the server and are never stored. Values coming in (a request's or a loader's input, a parsed command output, a Docker answer) may be a Dto.
- A Dto is never named `...Data`. Name it for what it is (`ProposedPolicyOverride`, `TunlerStatusOutput`), not for its base.
- Each kind lives in its subject's own folder: `Data/`, `Dtos/` or `Resources/`.
- A loader takes a Dto or Data input and gives a Data or Resource output.
- Properties: a Dto has every property readonly. A Data or Resource never has a readonly property outside its constructor, because Spatie fills body properties after construction and a readonly one silently stays empty. Promoted constructor parameters may be readonly in both.
- A collection is typed `array` or `Collection` with `#[DataCollectionOf(X::class)]`, never `DataCollection`.

`tests/Architecture/DataExitsTest.php` traces where each class's values go and fails on a wrong base or a Dto named Data. `php tools/refactoring/data-bases.php` lists the same faults, `--moves` prints the moves, and `--apply` switches the bases and moves the classes with every reference.
