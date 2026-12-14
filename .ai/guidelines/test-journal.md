# Tests work through the engine's test case

- A test extends `App\Engine\Testing\EngineTestCase` and seeds through it: `actor()` signs a user in, `newActor()` makes
  another one, `asActor($actor, ...)` does work as someone, `domain(TasksApi::class)` gives a domain's API, and
  `dispatch($command)` runs a command. Seed through the domain's API or its commands, never by writing rows.
- Events are recorded with `recordEvents()` and asserted with `assertRaised()` and `assertNotRaised()`.
- What several tests of a domain seed the same way is a trait in its `tests/Support`, such as `SeedsAccounts`. A test of
  another domain may use it.
- No hand-rolled mock data: every answer a mock gives in a test is played from a real recording with only fake values in
  it: `RecordedDocker` for Docker, and the recordings of Claude Code and Codex. A missing answer is recorded from the real
  program (Haiku on Claude Code, Luna on Codex), sanitized to fake values, and played.
