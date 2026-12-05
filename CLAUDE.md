@JOURNAL.md

@AGENTS.md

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

=== .ai/agent-skills rules ===

# Agent skills: how an agent reads them and how one is written

## How an agent reads a skill

- A session is handed its skills once, at its first run: the skills its profile and context select from the newest ready generation are written into the session's folder, which each run mounts read-only where its driver reads skills (`App\Skills\SessionSkillService`). A child agent gets its skills the same way as any agent.
- The agent loads a skill with its driver's own way of loading skills, before it uses the tools the skill covers. A skill's description says when to read it: "Read before reading or answering messages."
- An agent reaches the journal only through its MCP tools, so a skill names tools exactly as their `#[Name]` says (`messages_read_unread`, `dispatch_subagent`), never a shell command.

## Where a skill lives

- A skill is a Markdown file in its owner's `resources/skills` (core's in `resources/skills/core`, a domain's in `domain/<Domain>/resources/skills`) and one class implementing `App\Skills\Contracts\Skill`: its key (`journal-<subject>`), its name, its description, its condition and `SkillSections::fromFile(...)`. Core lists its classes in `app/Skills/Shipped`; a domain returns them from its `skills()`.
- The condition says who is handed it, from `App\Skills\Conditions\Conditions`: `everyone()`, `granted(...)`, `profiles(...)`, `profileBases(...)`, `drivers(...)`. A skill every agent needs, such as journal, messages, inboxes, tasks and plans, is `everyone()`, as every agent, a subagent included, gets its work through its inbox.

## How a skill is written

Write it in the shape of version 5's memory skill:

1. A title and one short paragraph that says what the thing is, in plain words.
2. A few short sections of rules, each a list: the tool to use for each action, with its arguments where they matter.
3. One ladder for the decision the agent gets wrong most: numbered questions, "go down these steps and stop at the first yes", each step saying exactly what to do.
4. Last, how to read what exists: the tools that list and read it.

- Every line tells the agent what to do and when. Never explain how the journal works inside, never tell its history, and never describe a tool's arguments that the tool's own schema already describes.
- Plain words, short sentences, no em dashes, at most about 80 lines. Anything longer is two skills.
- Name every row with its type and number (task 12, doc 3), and every tool by its exact name.
- A message that needs nothing more gets a reaction, never a reply, and a journal notice is acted on, never answered: every skill whose subject sends messages says so where it applies.
- When a tool is renamed or removed, every skill that names it changes in the same commit.

=== .ai/agent-states rules ===

# An agent's behaviour lives in its states

- What an agent has to do next, how far along it is and what it still waits on lives in a state on its stack. A state keeps its own values (a count, a list, a step, a flag) as its data and changes them itself when it hears a hook call or a fact. Its own values are properties, never constructor parameters.
- No column, table, listener or service outside the stack keeps a count, flag or list for a state, and nothing outside a state works one out for it. One builder makes every state from its saved values; there are no state factories.
- A fact reaches every active stack that holds a state listening for it; nothing addresses or tells stacks a fact.
- A state's methods are laid out in order: constructor, reference makers and own answers unmarked, then Lifecycle, Hooks, Events, Internals; `tools/refactoring/state-sections.php` lists every fault.
- Nothing outside a state tells, reminds or steers an agent: text the journal gives an agent at a session start, after a compaction or at any hook moment is the answer of a state on its stack that hears that moment, never of a handler, pipe, listener or service.
- An architecture test fails on a state handed a worked-out flag, count or list.

## Behaviors belong to their state

- A state declares its reusable receivers in `behaviors()`. Return a list of fresh named behaviors in call order. A state may choose a different list on each call.
- A behavior may hold readonly settings and a reference back to its owner. Only the state keeps progress. Only the stack asks whether a state is finished.
- A behavior may answer hooks, facts and lifecycle moments. Its effects belong to its owner's frame. Only an owning state can push a frame.
- Each reached frame calls its state first, then its behaviors in list order. All selected receivers of the frame answer before the walk stops on its first allow or deny.

=== .ai/composing-commands rules ===

# One action, one command that reads as the whole story

- What a user or an agent does is one command. Its handler yields the small commands that each do one thing, in order, in one transaction, so the whole action reads top to bottom in one file and rolls back as a whole. `DispatchSubagentHandler` is the model: it yields `StartAgentCommand`, `OpenInboxCommand` and `SendMessageCommand`, and that is all a dispatch is.
- Reuse what exists. A step that an existing command already does is that command, yielded; a new small command is written only for a step nothing does yet, and it stays small enough to be reused.
- Never scatter one action over listeners, jobs, services and states that a reader has to hunt down. A listener or a state is for something that reacts to a fact later, not for the next step of the same action.
- Build the bare bones first. Leave out permissions, grants, limits, reservations, reuse switches and other policy until they are asked for: each can be added later as one more yielded command or one more check, and building them in up front makes the design messy before it works. Giving an agent a project is mounting a folder into its container; anything more waits until it is needed.
- When a simpler composing command replaces a scattered path, the scattered path is removed in the same change, with everything that only existed to serve it.

## How a composing handler is written

- The handler returns a `Generator`: `yield new XCommand(...)` runs the child inside the parent's transaction, and `return yield new XCommand(...)` hands on the child's result. Type it `@return Generator<int, Child|Other, ChildResult, Result>`.
- Mark the handler `#[AtomicChildren('<why the children belong to this action>')]`, so its children commit or roll back with it.
- A child uses its parent's transaction. A child marked `#[ReadsOneSnapshot]` requires the parent to open a snapshot. A child with no snapshot requirement can run in either isolation.
- A command that only another action runs is child-only: it carries no `#[Authorize]` and no `#[Entry]`, and its doc comment says which action runs it ("only the move that numbered the output runs it"). `EndActorInboxParticipationCommand` and `ApproveProvenReaderCommand` are examples.
- A command carries ids, value classes and `list<...>` of them, never a map and never an Eloquent model: pass `ActorReference`, `RecordIdentity` or a Dto, and let the child load and lock its own row.
- A handler never injects another handler or calls one through the bus: the step is a yielded child. A service that ran several commands in a row becomes the handler that yields them.
- A fact that must wait for the commit defers itself: `yield new TaskRunClaimed(...)->afterCommit()`.
- Every new child command has its own test under `tests/Commands`, and the composing command's test proves the whole action, its children's effects included.

=== .ai/configured-layouts rules ===

# Pages are configured by the backend

What a page shows comes from the server as typed data: its texts, its items, its actions and the configuration of its
layout. The frontend draws that data through layouts and shared components, and writes only what truly has to be
drawn by hand.

## The backend says what is shown

- Every text a page shows comes from the backend: titles, labels, item lines, empty states, notices, button, menu and
  form labels. A layout and a page drawn on the list page layout hold no wording of their own;
  `tests/Architecture/PageTextsTest.php` fails on one that does. A component (a page's partial, a reader, an item
  component) may still hold its own words.
- A layout's configuration is a typed Data value the page object sends. The Vue page passes it on whole, never builds
  it again.
- An action is data: its label, its icon, and what it does: a route it visits, or the name of a dialog it opens,
  filled in by hand or drafted by an agent (`PageActionData::visit`, `::dialog`, `::draft`). Options behind a caret
  and a menu behind the ellipsis are lists of the same actions.
- A layout adds no padding around the content it holds, and draws every action, empty state and item one way.

## Pages of one kind extend one base page

- Pages that share a layout are one kind, and every page of a kind extends that kind's base page object. The base
  sends the layout's whole configuration as one computed `layout`; a page names only what is its own, through the
  base's methods, and never repeats a field another page of its kind also sends.
- A new kind of page gets its base page object and its layout in the same change as its first page, never a page that
  sets the frame's texts itself.
- A kind's base page object and the Vue layout that draws it share one name. The kinds today: a list page extends
  `ListPageLayout` and is drawn by `ListPageLayout.vue`; a setup step extends `SetupStepPageLayout` and is drawn by
  `SetupStepPageLayout.vue`.
- Every abstract page object is a layout and its name ends in `Layout`, a section's own base too (`AgentsPageLayout`,
  `TaskShowPageLayout`), and it lives in `app/Http/Layouts` or a domain's `src/Http/Layouts`; only the root
  `PageObject` does not. `tests/Architecture/PageLayoutNamesTest.php` fails on
  one that does not.
- `tests/Architecture/PageLayoutBaseTest.php` fails on a Vue page that draws a kind's layout while its page object
  does not extend that kind's base. A new kind adds its layout and base to the test's map.

## A setup step is a SetupStepPageLayout

`App\Http\Layouts\Setups\SetupStepPageLayout` is the page object every setup step extends; it sends the run's `cursor` and
one computed `layout` (`SetupStepLayoutData`) that `resources/js/layouts/SetupStepPageLayout.vue` draws: the setup's bar,
the title, the line, the option cards, the step's own content in the default slot, Back and the way on, and the line
on finishing later.

- `title()` and `line()`: the step's heading and the line under it.
- `back()` and `primary()`: a `SetupActionData` with its label and the choice it makes, or none. A primary with no
  choice is handed to the page as `@act`, for a step that acts itself (finishing, opening a folder picker).
- `options()`: one `SetupOptionData` card per way on, each making its choice.
- `isCentred()` for a greeting or a last step, `isWide()` for a step with a long command.
- A page whose title, line or buttons depend on a live prop lists `layout` among its live props.

## A list page is a ListPageLayout

`App\Http\Layouts\ListPage\ListPageLayout` is the page object every list page extends; it sends one computed `layout`
(`ListPageLayoutData`) that `resources/js/layouts/ListPageLayout.vue` draws. A page names what it lists and how; the
base searches, filters and pages the query in the database, and makes items of only the one page it fetched.

- `query()`: every record the page may list, in its order, as an Eloquent query. Records the code holds in memory, such as
  the skills it ships, are an `ItemQuery`.
- `itemsOf(Collection $items)`: one page of items as `ListPageItemData` (key, label, line, address, icon, state mark),
  read together so a page reads what they show in one go. An item component's data extends `ListPageItemData`.
- `searchProvider()`: the class that filters the query to the words searched for (`SearchProvider` for a database
  query, `ItemSearch` for an item query), named by class string; `searchLabel()` null searches only from outside.
- `filterType()`: the enum of the list's filters (`ListFilter` or `ItemFilter`), both extending the one `Filter` contract whose `filter()` applies them; every class named a filter implements `Filter` (`FiltersExtendFilterTest`); its case of value `''`, or else its
  first case, shows when none is chosen. A page whose filters are not a fixed set overrides `filters()`.
- `title()`, `emptyNotice()`, `startNotice()`, `actions()`, `views()`, `note()`, `selectedKey()`, `creationForms()`.
- `itemComponent()`: null for the default item, or the path of the page's own item component from its owner's
  `resources/js` folder, without `.vue`. A domain never writes `domain/<Domain>/...`: the journal prefixes the page's
  own domain, and core names its components from `resources/js`.

```php
/**
 * @extends ListPageLayout<Rule>
 */
#[TypeScript]
final class RulesPage extends ListPageLayout
{
    public function __construct(
        #[Hidden, FromContainer(Request::class)]
        public readonly Request $request,
        #[Hidden, FromContainer(RuleRepository::class)]
        public readonly RuleRepository $rules,
    ) {}

    protected function title(): string
    {
        return 'Rules';
    }

    protected function query(): Builder
    {
        return $this->rules->query();
    }

    protected function itemsOf(Collection $items): array
    {
        return array_values(array_map($this->itemOf(...), $items->all()));
    }

    protected function searchProvider(): string
    {
        return RuleListSearch::class;
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Rules, 'No rules yet', 'A rule holds for every agent until it is removed.');
    }
}
```

## A page about one record is a child page

A list page is abstract, and every address it has is a page class of its own that extends it: the list alone, one
record beside the list, and each tab of that record. Nothing picks what it shows from a value: a section, tab, view or
shown record has its own route and its own class, and only a list's search words, filter and page number stay query
values (rule 157). `tests/Architecture/ChildPagesTest.php` fails on a route with `{tab}`, `{section}`, `{view}` or
`{panel}`, on a request that reads a chosen tab, and on a child page that does not extend its provider.

- `TasksPage` (abstract) lists; `TasksIndexPage` is the list alone; `TaskShowPage` (abstract) is one task beside the
  list and implements `ChildPage` and `TabPageProvider` with the `ProvidesChildPages` trait; each tab, such as
  `TaskLogsPage`, is a final class with `ROUTE`, `key()`, `label()`, `route()`, `position()` and `countFor()`.
- A tab is registered from its owner's service provider: `TaskShowPage::registerChild(TaskLogsPage::class)`. Any domain
  or plugin may register a child the same way; the parent never names its children.
- The record a page is about comes from `<Page>PageTargetResolver` into `<Page>PageTargetData` (`TaskPageTargetData`),
  sent as the prop `target`, with its tabs from `ChildPageTabData::tabsOf(XShowPage::childPages(), ...)`. A tab's own
  content is one more prop with its own resolver, read only on that tab's page.
- The request is a `TargetFormRequest`: `targetParameter()` names the route value, `targetId()` is the one id read,
  `targetNumber()` reads a numbered record, and a subclass changes only `protected idOf(string $value)`. A request reads
  optional input only through `ReadsOptionalInput` (`optionalString`, `optionalInteger`), never a `filled()` guard.
- The page names the component for its slot with `slotComponent()` and the one below its tabs with `tabComponent`,
  as `relativeComponent('<path>')` from its owner's `resources/js` folder.

The Vue page is one generic Index that passes the layout and every other prop on; the slot component draws the record
and its tabs, and visits a tab's address when it is chosen:

```vue
<script setup lang="ts">
defineOptions({ inheritAttrs: false });
defineProps<{ layout: ListPageLayoutData }>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="layout.slotComponent !== undefined" :page-props="{ ...$attrs }" />
</template>
```

## What stays in the frontend

- A component is written only for what data cannot say: an item that draws differently (named by `itemComponent()`,
  such as a reminder's due time in the viewer's own time), the record beside the list and its tabs, a form's inputs.
- The slot beside the list is the one place a list page fills, with the component its page names. A page never draws its own header, actions, empty state, search,
  filters, views, pager, items or creation dialogs.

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

=== .ai/data-dto-resource rules ===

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

=== .ai/dead-code rules ===

# No dead code, and every command has a way in

- Code that nothing in the running journal reaches is dead, even when a test reaches it. Delete it together with the tests that only test it. A test never keeps code alive.
- Do not write a class ahead of its caller: write the caller in the same change.
- A command is reached only when a route's controller, an MCP tool, a listener, a state or another handler dispatches it. Never write a command without its way in. A command nothing dispatches gets an MCP tool or is removed, and that choice is the user's.
- A frontend type the Vue code names, and a class a doc comment names, count as used.
- A fixture module under `tests/Fixtures/Modules` is a domain of its own: it throws its own refusal (`NoteRefused`, `EntryRefused`), never a class from outside its module.

`php tools/refactoring/dead-code.php` lists the commands nothing dispatches and the dead classes. It follows every class name, doc comment name and frontend type name from what the framework reaches on its own. `--delete` removes the dead classes but never a command.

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

=== .ai/drivers rules ===

# Drivers declare what differs between them

- Both drivers run headless: Claude Code with `--print`, Codex with `exec`.
- No code asks which driver it runs on: no driver key, label, hook protocol or class is compared, matched or tested with instanceof outside that driver's own folder. What differs between drivers is declared by each driver (its adapter or capabilities) and asked of it. `DriverIdentityChecksTest` fails on such a check.

=== .ai/dumb-inboxes rules ===

# Inboxes

An inbox keeps its members and messages. Open it by its members, and use its ID to refer to it.

An actor can name an inbox as its default. A chat can use an inbox for its messages. Keep those meanings with the actor or chat. Inbox models and commands deal with memberships, messages, labels, and delivery.

=== .ai/enforce-tests rules ===

# Test Enforcement

- Add or update the test that proves each behaviour or logic change, in the folder of its kind, and name it where the change is reported.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests by name and ensure they pass; inside a plan phase, run them once at the phase's end.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== .ai/event-groups rules ===

# Events belong to a group

- Events of one subject form a group, and every event of a group implements that group's one base type: every chat event implements `ChatEvent`, every message event `MessageEvent`, and so on for sessions and starts, accounts, shares, tasks and every domain.
- A listener that means a whole group is typed on the group type, never on a hand-kept list of events, so a new event of the group is heard without being added anywhere.
- An architecture test fails on an event class with no group type or more than one, and on a group listener wired to single events. A new event gets its group type when it is written.

=== .ai/http-requests rules ===

# HTTP requests go through the HTTP client

- Every HTTP request the journal sends goes through Laravel's HTTP client (`Illuminate\Http\Client\Factory` or `Http`), the Docker Engine API on its unix socket included (`withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $socket]])`).
- Never build a request as text, with a request line and headers joined by `\r\n`, and never write one to a socket with `stream_socket_client` and `fwrite`.
- A long response is read as it streams, through the client's handler, never through a hand-opened socket.
- A test fakes the client with `Http::fake()` or plays a real recording, never a hand-written socket answer.

=== .ai/inertia-pages rules ===

# Inertia v3 in this project

Laravel Boost writes `.claude/skills/inertia-vue-development/SKILL.md` from Inertia's own skill, and this guideline
comes first. It holds the corrections to that skill, checked against `@inertiajs/vue3` 3.11.0 in
node_modules, and this project's rule for pages.

## Pages change and read only through Inertia

- A page changes data with `<Form>`, `useForm` or a router visit to the page's own action route, through
  `sendPageAction(route, data, { only })` from `@kit/pageActions` or `keyedPost` from `@kit/keyedPost`. The controller
  answers with a redirect back through `App\Http\Responses\PageActionResponses` (`back()`, `backWithNotice()`,
  `backWith()`), never with JSON; a refusal comes back as the page's errors. A flashed `notice` shows as a toast.
- A page reads extra data through a loader its owner declares with `Loader::make(key, Reader::class)` in its
  `loaders()` (a `LoaderProvider`; `->visibleWhen(Check::class)` guards it; the shell's own loaders are in
  `App\Http\Pages\ShellLoaders`). The frontend calls
  `load(descriptor, input)` or, riding on a write, `loadAfter(descriptor, input, send)` from `@kit/loaders`, with the
  typed descriptors generated into `resources/js/generated/loaders.ts`. The call is a same-page partial reload whose
  `X-Journal-Loader` header names the loader; `App\Http\Responses\LoaderProps` answers it under `load_<key>` or
  `loaderFailure` (ok, invalid or unavailable).
- A page is a controller that renders its page object: one `#[TypeScript]` Spatie Data class per page with `Lazy|T`
  props set in its constructor (`Lazy::closure` sent with the page, `Lazy::inertia` only when asked,
  `Lazy::inertiaDeferred` after the first paint), its dependencies as `#[Hidden, FromContainer]` constructor
  parameters and each prop from a private `resolveX()`; the controller only renders it. The server sends what is
  shown, texts and layout configuration included (see "Pages are configured by the backend"); the Vue page draws it,
  its props typed from the page object. The server names a component only where a layout asks for one, such as a list
  page's own row (`ListPageLayout::rowComponent()`), and never a window, slot or layout.
- What every page receives beside its page object is the typed app context, `App\Http\Pages\AppContext\AppContextData`, a page
  object of the same shape shared from the Inertia middleware's `share()`, read with `useAppContext()` from
  `@kit/appContext`.
- Every link to a journal page is Inertia's `<Link>`, given a Wayfinder route object (`:href="task(7)"`); the shared
  `Button`, `MenuItem` and `TextLink` render one when given an `href`. A plain `<a>` is only for another site or a
  place on the same page.
- Pages stay current through Inertia live props: `App\Http\LivePageProps` marks a page's props live on the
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
  `App\Records\Concerns\RaisesEvents` trait on a model that implements `App\Support\Eloquent\Contracts\EventSource`. A refused or
  repeated transition raises nothing.
- A model never writes another row: not another model's row, not another row of its own class, not a bulk
  `update` or `delete`. Work across rows lives in a support class or the handler, which calls each row's own method.
  A row that two requests may make at once is made with `insertIfAbsent` from `App\Support\Eloquent\Concerns\InsertsAbsentRecords`.
- Handlers and supports never dispatch a business event. A fact with no row to raise on, such as a command-level fact
  carrying the command's operation or reason, is yielded as `new App\Bus\Results\AfterCommit($fact)`.
- A listener whose writes must commit or roll back with the command is marked
  `#[App\Bus\Attributes\Listeners\InCommandTransaction]`; it runs inside the transaction. Every other listener hears the
  fact after the real commit. A domain's in-transaction listener on another domain's fact is admitted only when the
  event, or the group it listens through, carries the owner's `#[TransactionListenerConsent]`.
- Requests (an event a listener answers at once, such as `StateTypesRequested`) stay synchronous; projections (such as
  `AccountsChanged` and `PlanProgressChanged`) are public listeners that derive their event from committed facts.

`ModelOwnRowTest`, `EventProducerTest` and `ModelRaiseCallerTest` check this. Their lists in
`tests/Architecture/EventOwners` and `tests/Architecture/RaisingTransitions` name each event's owner and each transition that raises.

=== .ai/named-steps rules ===

# Work is named, never worked out inline

A call reads as a sentence of named values. Work done inside its arguments, or a closure doing a job of its own, gets a name.

- **Inline arguments.** An argument never works something out inline:
  - a call spread over several lines;
  - a call that builds a string from several values (`md5($a.'|'.$b)`, `"{$a}:{$b}"`);
  - in a call whose arguments run over several lines, a call with arguments anywhere inside an argument. That includes a concatenation (`'load_'.str_replace('.', '_', $key)`), arithmetic (`$start + strlen($bytes)`), a ternary or a cast that holds such a call.
- Bind such a value to a local variable named for what it holds, just before the statement, or name it as a private method. Arrays and `new` list their values and are not searched inside. An exception's own `new self(...)` may build its message inline; any other class's `new self(...)` follows the rule.
- **Closures.** A closure is never kept in a variable, never holds another closure, and never loops (`array_any`, `array_filter`, a collection's `contains`) as one side of `&&` or `||`. Write a private method named for the question it answers, and pass it on as a first-class callable: `array_map($this->stepAt(...), $places)`.
- A closure that builds an object from several computed values is a private method too (`typedSecretAt(int $index): TypedSecret`).

`tests/Architecture/InlineArgumentsTest.php` and `tests/Architecture/NestedClosuresTest.php` check this. `php tools/refactoring/hoist-arguments.php [--apply] [--names=<file>] <paths>` moves inline arguments into named variables, and lists those it cannot name or move safely. In the names file, each line is `<file>:<line> <name>`.

=== .ai/names rules ===

# Names are checked by a scan, never approved by list

- No name is written down as approved. `php tools/refactoring/name-faults.php` reads every name of the project fresh (PHP, frontend, shell scripts, file names) and refuses each that breaks the grammar of `tools/refactoring/name-grammar.php` or holds a word of `tools/refactoring/naming/forbidden-words.txt`. The names check and `NamesFollowTheRulesTest` run it. Run it at every phase end, every plan end, and whenever the user asks.
- `php tools/refactoring/name-words.php --since=<commit>` lists the words that are new since a commit, and without `--since` every word with its count, so a word that slipped through is found. A word we do not want goes into `forbidden-words.txt`; a verb with a better word goes in as `verb:<word>`; a bad shape goes into the grammar.
- A name says what a thing is, never what will be done with it (`PendingStep`, not `StepToRun`); an action starts with its verb; an event says what happened; a yes or no reads as a question; an action that tells someone notifies.
- Rename with `php tools/refactoring/name-faults.php rename <word> <new word> [--type=] [--namespace=] [--path=] [--verb]`, read the list it prints, then add `--apply`: it renames PHP, TypeScript and Vue names from each language's syntax tree, never by search and replace. Shell names are renamed by hand.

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

=== .ai/shared-components rules ===

# The frontend is built from the shared library

Shared Vue components live in `resources/js/components/<type>` and are imported as `@components/<type>/<Name>.vue`. Group them by what they do, such as `button`, `dialog`, `form`, `list` and `menu`. Layouts live in `resources/js/layouts` and use the `@layouts` alias. Shared TypeScript modules use `@shared`. Keep components specific to one page in that page’s `pages/<page>/partials` folder. Pages compose those parts from server-provided data and wording.

- Before writing any markup that draws a control or a surface (a button, a tab, a dialog or any of its parts, a menu, a list row, a field, a badge, an empty or loading state, a pager), find the library part that draws it and use it. Search the library folder first; never rebuild one inside a page, panel or domain.
- A page never restyles a library part to make it look right, such as adding a cursor, padding or colours to one tab bar. When a part looks wrong in one place, fix it in the library so every use gets the fix, or add a variant to the part.
- A missing piece is added to the library, small and on its own, in the same change that needs it. It takes props for what varies and slots for what it holds, so it can be combined with other parts, never a large component that does several jobs.
- Two pieces of markup that draw the same thing are one library part. When you find a local copy while working, move it into the library and point every copy at it.
- A domain shows another domain's UI only through that domain's `exports` folder, never by importing its pages or generated types.
- Every library part keeps its own test beside it, and a new variant or slot comes with its test.

=== .ai/shell-scripts rules ===

# Shell scripts

- A script reads as a list of named steps: a header of at most three lines, a `main` that calls plainly named step functions in order, and `main "$@"` on the last line.
- Each step is small, with at most one line of why above it. No comment block longer than three lines.
- Code two scripts need lives once in the shared shell library and is sourced, never copied.
- No script body inside `compose.yaml`: it is a file of its own.
- A shell script holds shell only: no Python, PHP or JSON pasted into it. Each such piece is a small file of its own with a plain name that the script calls; JSON a script writes comes from a template file.
- `main` declares every value the script works with and takes each from the step that produces it (`newest=$(find_newest_commit)`); a step prints its result or does its work, and every variable it assigns is `local`. Function names are short verb_noun words with no articles: `fetch_commit`, never `fetch_the_commit`.

=== .ai/test-journal rules ===

# Tests work through the test journal

- A test seeds with the test journal's verbs, sends every command with `run`, `runAs`, `runAsStart`, `asSystem` or `asOwner`, and asserts with the journal's assertions, written fluently.
- A test never binds a mock into the container, sets an actor by hand or keeps a private helper where a journal verb fits. A missing verb is added to the test journal and proven by a test of the fixture (FixtureVerbsProvenTest).
- A fluent chain keeps one subject: every call in it returns that same subject. Work on an inner object (the test host, a mock, an agent, a host process) goes in a closure that receives it: `->runTestHost('Mac', fn (TestHost $host) => $host->chooseActiveAccounts())`. Never a verb that carries the inner subject in its name (`chooseActiveAccountsOnTestHost`), and never a call that switches what the chain returns. The test journal follows Inertia's scoped assertions.
- No hand-rolled mock data: every answer a mock gives in a test is played from a real recording with only fake values in it: the Docker mock's containers, and the Claude Code and Codex mocks. A missing answer is recorded from the real program (Haiku on Claude Code, Luna on Codex), sanitized to fake values, and played.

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
- Use TitleCase for Enum keys: `FavoriteColour`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- The journal installs and updates through its own Docker setup (`.docker`, `scripts`); every step of it is tested with the Docker mock.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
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
