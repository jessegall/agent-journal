# Tests

## What gets one

- Every command, page, tool, state, listener and terminal menu has one test class, in its domain's `tests` folder under its kind. It
  proves what it does, what it refuses and what comes back. It is named with the attribute of its kind: `#[CommandTest(...)]`,
  `#[PageTest(...)]`, `#[ToolTest(...)]`, `#[StateTest(...)]`, `#[ListenerTest(...)]`, `#[TerminalMenuTest(...)]`, or `#[Tests(...)]` and
  `#[EngineTest(...)]` for any other class. A script is named by its path with `#[ScriptTest(...)]`.
- A job, a route or a reader has a test of its own only for what those cannot show.
- A frontend test is for behaviour the server cannot show. A component that only draws has none.
- Copy, styling and layout need none.

## How it works

- A test extends `EngineTestCase`: `actor()` signs someone in, `asActor(...)` works as another, `domain(TasksApi::class)` gives an API,
  `dispatch($command)` runs a command. Seed through an API or a command, never by writing rows and never with a factory. What several tests
  seed is a trait in the domain's `tests/Support`.
- Events: `recordEvents()`, `assertRaised()`, `assertNotRaised()`. Pages: Inertia's `assertInertia`, with `reloadOnly` and `loadDeferredProps`.
- Never compare a sentence: assert the exception and its fields, or what the code builds.
- Never wait out real time or shrink a real value: travel in time.
- What a driver or Docker answers is played from a real recording with fake values, never written by hand.
- Code only tests use stands in a `tests` folder, or a `testing` folder in the frontend.

## Docker

- Everything that talks to Docker is tested against the Docker mock: install, update, start, stop, images, the scripts, and the whole life of
  a session. Such a change and its scenario are one commit. No change to the pipeline is pushed without one.
- `composer test:docker` runs the same scenarios on a real Docker. `composer test:screens` walks every terminal screen; run it after a change of
  a screen or its scripts.

## Pages

- `composer test:pages` opens every page from the others and reads each value of a page by itself: the switch must give the page as it is
  opened whole, and a reload reads nothing it does not name. It takes its pages from the routes. A page with a new kind of record in its address
  needs one line in `PageSwitchTest`. Run it after a change of a page, a layout or what they read, and before an install; `composer test`
  leaves it out.

## Running them

- Tests run in Docker only: `composer test:affected` for a change, `composer test:run -- <files>` for named ones. Never two runs at once.
- In a plan, write the whole phase first. At its end run the affected tests, Pint, PHPStan and the judge once, fix what they
  find and go on.
- After a failure fix everything on the list, then rerun only what failed, by name.
- `composer test` runs at the end of a plan or when the owner asks. Drain its failures: list each failed test, group them by cause,
  fix the biggest cause first, then rerun the failed ones in small runs until the list is empty. No second full run.
