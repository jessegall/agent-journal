@JOURNAL.md

===

<laravel-boost-guidelines>
=== .ai/actors-not-agents rules ===

# Actors, never agents or users directly

An agent and a user are both actors. Wherever code means who did, holds, owns or is asked something, name the actor: an `ActorIdentity`, or `actor_type` and `actor_id` columns. Never store or pass an `agent_id`, `session_id` or `user_id` for that.

- A row owned by one actor uses Core's `BelongsToOneActor`.
- Who holds a record is a Core assignment to an actor.
- Where an agent works on something is a frame on its stack, never a stored agent or session.
- Agent and session ids appear only in Core's Agents and Hooks code, where the agent itself is the subject: its sessions, stacks, hook calls and drivers.
- `DomainActorColumnsTest` fails on a domain table with an agent or session column, and on a domain model method that takes or returns a `StackTarget` or `AgentContext`.

=== .ai/agent-states rules ===

# An agent's behaviour lives in its states

- What an agent has to do next, how far along it is and what it still waits on lives in a state on its stack. A state keeps its own values (a count, a list, a step, a flag) as its data and changes them itself when it hears a hook call or a fact. Its own values are properties, never constructor parameters.
- No column, table, listener or service outside the stack keeps a count, flag or list for a state, and nothing outside a state works one out for it. One builder makes every state from its saved values; there are no state factories.
- A fact reaches every active stack that holds a state listening for it; nothing addresses or tells stacks a fact.
- A state's methods are laid out in order: constructor, reference makers and own answers unmarked, then Lifecycle, Hooks, Events, Internals; `tools/refactoring/state-sections.php` lists every fault.
- An architecture test fails on a state handed a worked-out flag, count or list.

=== .ai/core-and-domains rules ===

# Core or domain

- Core is what the journal cannot run without: the machinery every part stands on (the bus, actors and access, agents, sessions and starts, records and links, the engine, settings, pages), and anything that every other part needs. Core never imports a domain.
- A domain is a capability the journal can run without. Each of these holds, or it belongs in core:
  1. Removable: switched off or deleted, core and every other domain still boot and work; whoever uses it does so only through its exported surface, behind a contract with an answer for when it is off.
  2. One way in: it depends only on core and on other domains' exported commands, events, contracts and values.
  3. Whole: it owns its subject end to end in its own folder (models, migrations, commands, events, pages, tools, texts, frontend and tests), and nothing of that subject lives outside it.
- An expansion pack is always a domain. A thing that every request, actor or domain needs (users and their access are the example) is core, however self-contained it looks.
- A domain uses another domain's exported commands, events, contracts and values freely, and a state may listen to any exported event and answer it with exported commands.
- Not exported does not mean private: it may simply not be exported yet. Never build a workaround around a missing export. If the thing belongs to that domain's public surface, add it to the exports; if it is an internal shared only inside the domain, use an exported way instead.

=== .ai/docker-mock rules ===

# Docker steps are tested with the Docker mock

- Everything an installation does with Docker is tested against the Docker mock in the normal suite: install, update, boot, start, stop, image builds and pins, the scripts in `.docker` and `scripts`, and the scripts compose runs.
- A change to such a script or step ships with its Docker-mock scenario in the same commit. Never push a pipeline change that no scenario runs.
- The same scenarios run against a real Docker only from the separate installation suite, never from `composer test`.
- Everything that talks to Docker has such a test, a session's whole life too: starting a session, a conversation through it (a chat message goes in through the journal and the host to a mock program, the reply comes back and the open page is told), stopping it, and a host restart with what happens to its containers. No code that runs a docker command or depends on a container is written or changed without its Docker-mock test in the same commit, and no session fix is handed to the user before that test passes.

=== .ai/draining-failed-tests rules ===

# Rerunning and draining failed tests

- After a failure, rerun only what proves the fix: the failed test methods by name (`composer test:run -- --filter=<method> <file>`) and the files touched since. Never rerun `composer test:affected` or the full suite to check one fix.
- A run that stopped on Pint, PHPStan, types or a fatal error before its tests: rerun just that check.
- Fix the whole batch, then rerun once: fix every failure on the list in one go, and only then rerun the failed tests. Never fix a few and rerun, never rerun in small batches.
- A full run that fails is drained, never run again until every failure is fixed:
  1. Write every failed test of the run to one file, one test per line by its node id, read from the run's output.
  2. Group the lines by cause: the same error, the same changed code, the same missing fixture. Put the biggest group first.
  3. Fix the biggest groups first, one after another, with no test run in between: a cause shared by many tests is fixed once, at its source.
  4. Then run small bounded runs of only the failed tests, by name, a few groups at a time, and delete each line whose test passes.
  5. A test that fails for a new cause gets its own group.
- When the file is empty, one full run proves the whole; a failure in it starts a new file.

=== .ai/driver-screens rules ===

# A driver's screens belong to the screen navigation

- A screen, menu or question of Claude Code or Codex is passed only by the journal's screen navigation (`app/Support/Screens`, `app/Support/KeyScripts`), from a recording of that screen under `resources/recordings/<driver>/<build>/screens`.
- Before fixing a start that hangs on a screen, look at what is recorded. A screen that is missing is recorded and added to the screens the navigation knows. Never write a new mechanism for it.
- No other code reads, guesses or answers a driver's screens, sends it keys, or writes a driver's own state files (such as `.claude.json` and its onboarding and trust fields) to make a screen go away.
- A screen the navigation does not know ends the start with what the screen shows; it never waits forever.
- One exception: a first-run screen may also be avoided by settling the account once, in exactly one named place, the account's first-run step of the sign-in service, and only together with the navigation knowing the same screen. Both exist: the account is left ready so the screen never shows, and the navigation can still pass it if it does.

=== .ai/event-groups rules ===

# Events belong to a group

- Events of one subject form a group, and every event of a group implements that group's one base type: every chat event implements `ChatEvent`, every message event `MessageEvent`, and so on for sessions and starts, accounts, shares, tasks and every domain.
- A listener that means a whole group is typed on the group type, never on a hand-kept list of events, so a new event of the group is heard without being added anywhere.
- An architecture test fails on an event class with no group type or more than one, and on a group listener wired to single events. A new event gets its group type when it is written.

=== .ai/inertia-pages rules ===

# Inertia v3 in this project

Laravel Boost writes `.claude/skills/inertia-vue-development/SKILL.md` from Inertia's own skill, and this guideline
comes first. It holds the corrections to that skill, checked against `@inertiajs/vue3` 3.11.0 in
node_modules, and this project's rule for pages.

## Pages change and read only through Inertia

- A page changes data with `<Form>`, `useForm` or a router visit to the page's own action route, through
  `sendPageAction(route, data, { only })` from `@kit/pageActions` or `keyedPost` from `@kit/keyedPost`. The controller
  answers with a redirect back through `App\Http\Responses\PageActionAnswers` (`back()`, `backWithNotice()`,
  `backWith()`), never with JSON; a refusal comes back as the page's errors. A flashed `notice` shows as a toast.
- A page reads extra data through a loader its owner declares with `Loader::make(key, Reader::class)` in its
  `loaders()` (a `LoaderProvider`; `->visibleWhen(Check::class)` guards it; the shell's own loaders are in
  `App\Pages\ShellLoaders`). The frontend calls
  `load(descriptor, input)` or, riding on a write, `loadAfter(descriptor, input, send)` from `@kit/loaders`, with the
  typed descriptors generated into `resources/js/generated/loaders.ts`. The call is a same-page partial reload whose
  `X-Journal-Loader` header names the loader; `App\Http\Responses\LoaderProps` answers it under `load_<key>` or
  `loaderFailure` (ok, invalid or unavailable).
- A page is a controller that renders its page object: one `#[TypeScript]` Spatie Data class per page with `Lazy|T`
  props set in its constructor (`Lazy::closure` sent with the page, `Lazy::inertia` only when asked,
  `Lazy::inertiaDeferred` after the first paint), its dependencies as `#[Hidden, FromContainer]` constructor
  parameters and each prop from a private `resolveX()`; the controller only renders it. The server never names a
  component, window, slot or layout; the Vue page decides what is shown, its props typed from the page object.
- What every page receives beside its page object is the typed app context, `App\Web\Data\AppContextData`, a page
  object of the same shape shared from the Inertia middleware's `share()`, read with `useAppContext()` from
  `@kit/appContext`.
- Every link to a journal page is Inertia's `<Link>`, given a Wayfinder route object (`:href="task(7)"`); the shared
  `Button`, `MenuItem` and `TextLink` render one when given an `href`. A plain `<a>` is only for another site or a
  place on the same page.
- Pages stay current through Inertia live props: `App\Web\LiveProps` marks a page's props live on the
  viewer's `journal.user` channel, `resources/js/framework/liveTransport.ts` carries them over the tab's one
  connection, and `composables/usePageChanges.ts` takes over each live reload as an async read that never cancels a
  form or a navigation.
- JSON is only for machine clients: the agent CLI's calls, the relay and the terminal's control stream. A sign-in
  challenge stays its own no-store request, so no page prop or history entry holds its secret.
- A post from a page with open state passes `only` and `preserveState`.

## Corrections to the official skill

- Deferred props: use `<Deferred data="users">` with a `#fallback` slot (the component throws without one); the
  default slot gets `{ reloading }`, and `#rescue` shows for `Inertia::defer(fn, rescue: true)`.
- `usePoll(interval, requestOptions?, pollOptions?)` returns `{ start, stop, polling }`. Use
  `background: 'throttle' | 'pause' | 'continue'`, not the deprecated `keepAlive`; `mode` is
  `'overlap' | 'cancel' | 'rest'`.
- Vue 3 pages need no single root element.
- The router snippet needs `Link` imported.
- The Vue export is `setLayoutProps` (and `resetLayoutProps`), not `useLayoutProps`. Layout props merge as dynamic,
  then the static `[Layout, { title }]` tuple, then defaults; dynamic ones reset on navigation. Use
  `defineOptions({ layout: Layout })`, never a `<Layout>` wrapper in the template, which remounts on every visit.
- Forms in v3: `useForm('post', '/url', data)`, built-in precognition (`validate`, `touch`, `withPrecognition`),
  `transform`, `dontRemember`, `wasSuccessful`, `recentlySuccessful`, `isDirty`; `processing` and `progress` reset only
  in `onFinish`. `<Form>` also takes `transform`, `options`, `error-bag`, `disable-while-processing`,
  `cancel-on-unmount`, `instant`, `validation-timeout` and `with-all-errors`, and children read it with
  `useFormContext()`.
- Flash data: `Inertia::flash()` on the server, `usePage().flash`, `onFlash`, `router.on('flash')`, `router.flash()`.
- `Inertia::once()`, `Inertia::merge()` with `router.reload({ reset: [...] })`, and `Inertia::optional()` (the v3 name
  of `lazy`).
- v3 removed Axios (use `http.onRequest`, or `axiosAdapter()` from `@inertiajs/core`); `progress.hide()` and
  `progress.reveal()` replace `hideProgress()` and `revealProgress()`; the head attribute is `data-inertia`; the
  packages are ESM only.
- `@inertiajs/vite` can generate the resolver and run SSR in dev; this project keeps a manual `resolve`, which must
  return the same component object for a page on every visit.
- Also in v3: `WhenMounted`, `router.query`, `preserveErrors`, `router.replaceProp`, `usePrefetch`, `cacheTags` and
  `<Link instant>`.
- In the `useHttp` example, name the field `term`, not `query`, which is also a method.

## Sources

`node_modules/@inertiajs/vue3/dist/index.js`, `node_modules/@inertiajs/core/types/types.d.ts` and
`node_modules/@inertiajs/vue3/types/usePoll.d.ts`; the v3 docs indexed at https://inertiajs.com/docs/llms.txt.

=== .ai/local-rebuild rules ===

# A local rebuild does only what the change needs

- After a change to the Go host only, swap it in with `sh scripts/dev-watch-host.sh --once` and restart the host service: seconds. Never run `journal local-host` for that.
- `journal local-host` is for a change to an image or to the setup. It builds an image only when what goes into it changed, and `.docker/helper/build.sh` checks, archives and records an image only when it came out different from the archived one.
- A Docker-mock scenario fails when an unchanged image is checked or archived again. A run that changes nothing ends in seconds.

=== .ai/models-make-their-rows rules ===

# Models make their own rows

A model makes and changes its own rows. Code outside a model never calls `Model::query()->create([...])`, `Model::create([...])` or `new Model` then `save()`, and never `update([...])` with a column array.

- Each model has a named static constructor that says what happens, such as `Task::file($title, $brief, $creator)`, `Plan::draft(...)` or `Host::enroll(...)`. It takes values and objects, never a column array, and maps them to its columns itself.
- A change is a model method that names it, such as `$task->cancelWith($reason)`, never a column write from a handler or controller.
- Tests seed rows through the test journal's verbs, which make them with the same named constructors.

=== .ai/models-raise-their-events rules ===

# Models raise their own events

A model method changes only its own row, and the fact of that change is raised by the same method.

- A transition saves its own row, checks the save (`assertSaved`), then raises its fact (`raise`), through the
  `App\Concerns\RaisesEvents` trait on a model that implements `App\Contracts\Events\EventSource`. A refused or
  repeated transition raises nothing.
- A model never writes another row: not another model's row, not another row of its own class, not a bulk
  `update` or `delete`. Work across rows lives in a support class or the handler, which calls each row's own method.
  A row that two requests may make at once is made with `insertIfAbsent` from `App\Concerns\InsertsAbsentRows`.
- Handlers and supports never dispatch a business event. A fact with no row to raise on, such as a command-level fact
  carrying the command's operation or reason, is yielded as `new App\Bus\Answers\AfterCommit($fact)`.
- A listener whose writes must commit or roll back with the command is marked
  `#[App\Attributes\Listeners\InCommandTransaction]`; it runs inside the transaction. Every other listener hears the
  fact after the real commit. A domain's in-transaction listener on another domain's fact is admitted only when the
  event, or the group it listens through, carries the owner's `#[TransactionListenerConsent]`.
- Requests (an event a listener answers at once, such as `StateTypesRequested`) stay synchronous; projections (such as
  `AccountsChanged` and `PlanProgressChanged`) are public listeners that derive their event from committed facts.

`ModelOwnRowTest`, `EventProducerTest` and `ModelRaiseCallerTest` check this. Their lists in
`tests/Architecture/EventOwners` and `tests/Architecture/RaisingTransitions` name each event's owner and each transition that raises.

=== .ai/names rules ===

# Names are checked by a scan, never approved by list

- No name is written down as approved. `php tools/refactoring/name-faults.php` reads every name of the project fresh (PHP, frontend, Go, shell scripts, file names) and refuses each that breaks the grammar of `tools/refactoring/name-grammar.php` or holds a word of `docs/naming/forbidden-words.txt`. The names check and `NamesFollowTheRulesTest` run it. Run it at every phase end, every plan end, and whenever the user asks.
- `php tools/refactoring/name-words.php --since=<commit>` lists the words that are new since a commit, and without `--since` every word with its count, so a word that slipped through is found. A word we do not want goes into `forbidden-words.txt`; a verb with a better word goes in as `verb:<word>`; a bad shape goes into the grammar.
- A name says what a thing is, never what will be done with it (`PendingStep`, not `StepToRun`); an action starts with its verb; an event says what happened; a yes or no reads as a question; an action that tells someone notifies.
- Rename with `php tools/refactoring/name-faults.php rename <word> <new word> [--type=] [--namespace=] [--path=] [--verb]`, read the list it prints, then add `--apply`: it renames PHP, Go, TypeScript and Vue names from each language's syntax tree, never by search and replace. Shell names are renamed by hand.

=== .ai/no-old-code rules ===

# Version 6 never holds old code

- Version 6 is the new version, so nothing in it is old: no old or legacy parser, class, method, enum case, column, route, fallback or compatibility path kept beside its replacement.
- No comment says a thing is old, legacy, deprecated, kept for now or stays until a cutover.
- When something is replaced, what it replaces is removed in the same change, with every caller moved. A replacement is never written beside what it replaces.
- Old code found while working is removed at its source at once, or filed as a task when the removal is large.
- An architecture test fails on a name or comment that marks old code.

=== .ai/parallel-tests rules ===

# Running the whole suite

- `composer test` runs Pint and PHPStan, then the whole suite in parallel with fresh worker databases (`php artisan test --parallel --recreate-databases`). Pass overrides to `composer test:run`, never to `composer test`: `composer test:run -- --processes=2` or `composer test:run -- --filter=ClaudeCodeHooksTest`.
- Each parallel worker runs on its own database `journal_hooks_test_test_<n>`; these databases are expected to stay after a run, and the next run recreates them.

=== .ai/plain-english rules ===

# Plain English in code

Write all code in plain English: name every class, method, variable, file and message with ordinary words and the terms commonly used in programming. Never invent words, use rare or poetic words, or coin your own jargon.

Class, interface, enum and trait names are short names, never sentences with a clause in them: a noun or noun phrase for what the type is or the role it plays (`StackTarget`, `PageProvider`, `MessageSender`), never a verb phrase about what its implementer does (`ProvidesPages`) and never a name like `ChangesWhatUsersSee`. Traits and attributes keep verb names (`HasComments`).

=== .ai/shell-scripts rules ===

# Shell scripts

- A script reads as a list of named steps: a header of at most three lines, a `main` that calls plainly named step functions in order, and `main "$@"` on the last line.
- Each step is small, with at most one line of why above it. No comment block longer than three lines.
- Code two scripts need lives once in the shared shell library and is sourced, never copied.
- No script body inside `compose.yaml`: it is a file of its own.
- A shell script holds shell only: no Python, PHP or JSON pasted into it. Each such piece is a small file of its own with a plain name that the script calls; JSON a script writes comes from a template file.
- `main` declares every value the script works with and takes each from the step that produces it (`newest=$(find_newest_commit)`); a step prints its result or does its work, and every variable it assigns is `local`. Function names are short verb_noun words with no articles: `fetch_commit`, never `fetch_the_commit`.
- The whole standard, the shared library and the mocks are described in `docs/shell-scripts.md`.

=== .ai/test-journal rules ===

# Tests work through the test journal

- A test seeds with the test journal's verbs, sends every command with `run`, `runAs`, `runAsStart`, `asSystem` or `asOwner`, and asserts with the journal's assertions, written fluently.
- A test never binds a mock into the container, sets an actor by hand or keeps a private helper where a journal verb fits. A missing verb is added to the test journal and proven by a test of the fixture (FixtureVerbsProvenTest).
- A fluent chain keeps one subject: every call in it returns that same subject. Work on an inner object (the test host, a mock, an agent, a host process) goes in a closure that receives it: `->runTestHost('Mac', fn (TestHost $host) => $host->chooseActiveAccounts())`. Never a verb that carries the inner subject in its name (`chooseActiveAccountsOnTestHost`), and never a call that switches what the chain returns. The test journal follows Inertia's scoped assertions.
- No hand-rolled mock data: every answer a mock gives in a test is played from a real recording with only fake values in it: the Docker mock's containers, the Claude Code and Codex mocks, and everything that passes between the Go host and the PHP journal. A missing answer is recorded from the real program (Haiku on Claude Code, Luna on Codex), sanitized to fake values, and played.

=== .ai/test-kinds rules ===

# What a test is and how it asserts

- Every entry point of the journal has its test, and a test says with an attribute what it tests:
  - every command has one test file under `tests/Commands` that seeds the state it needs through the test journal, runs the command itself (never a route, tool or host call) and covers its scenarios, refusals and edge cases (`#[TestsCommand]`);
  - every agent state has one (`#[TestsState]`), every command middleware one (`#[TestsMiddleware]`), every read one (`#[TestsRead]`);
  - every route, for each HTTP method it accepts, and every MCP tool has a test (`#[TestsRoute]`, `#[TestsMcpTool]`) that proves the request is reached, its access holds, and it dispatches the commands its action declares, with the right arguments, through every middleware to the test journal's bus sink, without running the command;
  - every hook moment of every driver has a test (`#[TestsHook]`); what a state decides stays in its state test.
- Beside these stand: unit tests (`tests/Unit`, `domain/*/tests/Unit`) of self-contained code, refused every query, HTTP call and bus run, with no database trait and a one second limit; machinery tests (`tests/Machinery`, `domain/*/tests/Machinery`) of engine code no entry owns, each naming the engine class it proves with `#[TestsMachinery]` and never an entry; Docker-mock tests (`#[TestsAgainstStandIn]`); and architecture tests. `EntryPointTestsTest` fails on an entry point no test names, on two tests naming one entry, on a test that names what no longer exists, and on a test of no kind. Any other test is removed, after what only it proves has moved into one of these.
- A check of the project's code is an architecture test in `tests/Architecture`, built on the PHP syntax tree through a `FileScan` read by `ScanCache` and asserted with the architecture TestCase's `assertNoFindings`, with a fixture that shows what it finds; never a separate script, detector or ad hoc file read.
- Every test of an Inertia page, or of a controller that renders one, uses Inertia's testing helper: `$response->assertInertia(fn (AssertableInertia $page) => ...)` with `component`, `has`, `where`, `missing` and `etc`; partial reloads with `reloadOnly` / `reloadExcept`, deferred props with `loadDeferredProps`, flash with `hasFlash` / `assertInertiaFlash`, props read with `inertiaProps()`. A test never builds an Inertia request by hand (no hand-set `X-Inertia`, `X-Inertia-Version` or `X-Inertia-Partial-*` headers).
- A test never compares a literal sentence: no assertion takes a string literal with a space in it as its expected value or message. Assert the exception class and its fields, or compare against what the code builds, such as the named exception's factory or a constant, so rewording a text never breaks a test. `LiteralSentenceAssertionTest` fails on any such assertion.
- Tests run with exception handling off, so the real error shows; a handled answer is turned on only where a test asserts it. Never debug through a handled redirect.
- A test or a replay never waits out real time or shrinks a real value: it travels in time. A real recording may wait real time and is never mocked or shortcut.

=== .ai/tests-at-phase-end rules ===

# Tests at the end of a plan phase

- A worker runs no tests or checks at all: no test of any kind, no Pint, PHPStan, vue-tsc, judge, names or texts check, not at a phase end and not after a fix. It writes its whole unit, proves each point with file:line, and asks for the merge once at the end. The main agent runs every check below at the merge and sends back what fails. The rest of this file is for the main agent.
- Work a plan phase by phase. Inside a phase, write every task back to back and run nothing between tasks: no tests, no checks, no code formatters (Pint) and no linters or static analysis (PHPStan, the commandments judge, type checks), not even for one file.
- At the end of each phase, once: `composer test:affected` (only the tests the changed files can break, read from the domain boundaries), then Pint, PHPStan and the judge (`journal commandments-judge-changes`). Fix what they find and rerun only what failed.
- At the end of the whole plan, once: the full suite, `composer test`. Never the full suite between phases, never in a loop.
- Commit after each phase, then go straight on to the next phase without stopping to report.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.6. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- The journal installs and updates through its own Docker setup (`.docker`, `scripts`); every step of it is tested with the Docker mock.

=== tests rules ===

# Test Enforcement

- Add or update the test that proves each behaviour or logic change, in the folder of its kind, and name it where the change is reported.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests by name and ensure they pass; inside a plan phase, run them once at the phase's end.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia renders every page of the journal: a controller renders the page's page object, and the page's Vue file under its owner's `pages` folder (`resources/js/<area>/pages` or `domain/<Domain>/resources/js/pages`) decides what is shown. See "Inertia v3 in this project".
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`setLayoutProps`), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- A test seeds its state with the test journal's verbs; a model factory is used only where no journal verb fits. See "Tests work through the test journal".

=== laravel-octane/core rules ===

# Laravel Octane

This application uses Laravel Octane, a long-running PHP server. The application bootstraps once and handles many requests within the same process.

- Never store request-specific state in singletons or static properties, because it can leak across requests.
- Use `config('octane.server')` to detect the active driver (`swoole`, `roadrunner`, or `frankenphp`).
- Prefer scoped bindings (`$this->app->scoped()`) over singletons for per-request services.

When working on Octane-specific features (concurrency, shared tables, memory, driver configuration, testing), invoke `octane-development` for detailed rules.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- Format the changed PHP files with `vendor/bin/pint --dirty --format agent`: at the end of a plan phase, or before a commit outside a plan; never between the tasks of a phase.
- Do not run `vendor/bin/pint --test --format agent`; run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. A test lives in the folder of its kind (`tests/Commands`, `tests/Routes`, `tests/Reads`, `tests/Machinery`, `tests/Unit`, `tests/Architecture`, and the same under `domain/*/tests`), names what it tests with its attribute, and works through the test journal; see "What a test is and how it asserts" and "Tests work through the test journal".
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Tests run in Docker only, through `composer test:run -- <files>` or `composer test:run -- --filter=<method> <file>`; never on the host.
- Run the narrowest set of tests that covers the change, and never the full suite to check a fix.
- After a failure, fix every failure on the list first, then rerun only the failed tests once; see "Rerunning and draining failed tests".

=== inertia-vue/core rules ===

# Inertia + Vue

- A Vue 3 component needs no single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
