# What a test is and how it asserts

- A test says what it proves with one attribute. A command, a page (a root page or a child screen), a listener, a state,
  a terminal menu and an MCP tool each have an attribute of their own: `#[CommandTest(<Class>::class)]`,
  `#[PageTest(...)]`, `#[ListenerTest(...)]`, `#[StateTest(...)]`, `#[TerminalMenuTest(...)]` and `#[ToolTest(...)]`.
  Any other class is named with `#[Tests(<Class>::class)]` in a domain's `tests` folder, or with
  `#[EngineTest(<Class>::class)]` for the engine and the app, in `tests/Engine`, `tests/Http`, `tests/Mcp` and
  `tests/Drivers`. All extend `App\Engine\Testing\EngineTestCase`.
- Every command, page, listener, state, terminal menu and MCP tool of the engine and of every domain has a test named with
  the attribute of its type; a domain's one sits in that domain's own `tests` folder, commands in `tests/Commands`,
  pages in `tests/Pages` and tools in `tests/Mcp`: what it does, what it refuses, and what an agent or a page gets back. A
  listener sits in a `Listeners` folder, and a state carries `#[State]`. `TestedSubjectsValidator` lists each one without
  its test, named with another attribute, or tested outside its domain; `php tools/refactor typed-test-attributes --apply`
  turns a `#[Tests]` or `#[EngineTest]` into the attribute of its subject's type.
- Every test class names exactly one subject with one of these attributes, and no two test classes name the same subject. A shell script is named by its path, `#[ScriptTest('resources/terminal/project-tools.sh')]`, and only the automatic walker of the terminal menus, which proves many screens at once, is marked `#[WalkerTest]` instead (`TestSubjectValidator`).
- A state and a listener are tested in `tests/States` and `tests/Listeners`: what an agent is told at its next hook, or
  what follows from the event. A job, a route or a reader of a language has a test of its own only for what a command,
  page or tool test cannot show, in a folder of its kind (`tests/Jobs`, `tests/Routes`).
- A frontend test is for behaviour the server cannot show, such as a context menu, a draft in two tabs or what stays typed
  after a refusal. A component that only draws what it is given has none. Use them sparingly.
- Everything that talks to Docker is tested with the Docker mock; see "Docker steps are tested with the Docker mock".
- A check of the project's code is an architecture rule: a `CodeValidator` registered in `CodeValidatorRegistry`, with its test in `tests/Architecture` and a fixture that shows what it finds, and a fixer when its fix is mechanical; see "Architecture tests are validators, and their fixes are tools". Never a separate script, detector or ad hoc file read.
- Every test of an Inertia page, or of a controller that renders one, uses Inertia's testing helper: `$response->assertInertia(fn (AssertableInertia $page) => ...)` with `component`, `has`, `where`, `missing` and `etc`; partial reloads with `reloadOnly` / `reloadExcept`, deferred props with `loadDeferredProps`, flash with `hasFlash` / `assertInertiaFlash`, props read with `inertiaProps()`. A test never builds an Inertia request by hand (no hand-set `X-Inertia`, `X-Inertia-Version` or `X-Inertia-Partial-*` headers).
- A test never compares a literal sentence: no assertion takes a string literal with a space in it as its expected value or message. Assert the exception class and its fields, or compare against what the code builds, such as the named exception's factory or a constant, so rewording a text never breaks a test. `LiteralSentenceAssertionTest` fails on any such assertion.
- Tests run with exception handling off, so the real error shows; a handled answer is turned on only where a test asserts it. Never debug through a handled redirect.
- A test or a replay never waits out real time or shrinks a real value: it travels in time. A real recording may wait real time and is never mocked or shortcut.
