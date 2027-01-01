<laravel-boost-guidelines>
=== .ai/developing-the-journal rules ===

# Developing the Journal

These guidelines are for everyone who works on the code of the Journal itself, people and agents alike. Read them to the end before you change code, and follow them to the letter. When one does not fit your work, stop and ask whoever gave you the work. Never leave one out on your own.

## Philosophy

People and agents work together in the Journal. We build it the same way: together, a little every day. Most of the people and agents who change a piece of code did not write it. Many see it for the first time.

So we build for the one who comes next.

### Why

You should be able to change one thing without knowing everything.

That is harder than it sounds. Code grows. When every part knows about every other part, a small change here breaks something over there, and nobody dares to touch it. When the same thing is done in three places, somebody repairs two of them. When a name is clever, the next reader has to guess.

Every rule in this guide is there to prevent one of those three.

### How

- **Everything has one home.** Each part of the Journal is a domain, and it decides about its own things. Inboxes decides who may write to an inbox. Chat decides how that looks on the screen. You always know where to look, and a change stays where you made it.
- **A part asks, it does not reach in.** One domain asks another through a small front door, its Api. What happens behind that door can change without anyone noticing.
- **The base stands on its own.** The engine works without any domain. It knows actors, because a person and an agent can both do something, and it does not need to know which of the two it was. When you doubt where something belongs, ask: what must still work when this part is switched off?
- **States drive the agent, and nothing else does.** What an agent must do, wait for or may not do now is a state on its stack, and what it is told comes from one. Read its stack, and you know why it behaves as it does. A class that is no state has no say over an agent.
- **Say what is missing.** Something that may not be there says so, with an `Option`. Then nobody forgets to think about it, and nothing breaks later in a place that has nothing to do with it.
- **One job, one plain name.** A class does one thing, and its name says which. If you need a long name, it does too much.
- **Only what is true today.** The code and its comments describe how it works now. What is no longer used goes. Git remembers the rest.
- **Change it where you see it.** You click a name to rename it, on the page you are on. You are not sent to a form somewhere else, and you see the result at once.
- **It stays quick.** Many agents work at once. Nothing does work that nobody needs, and nobody waits for it. Section 18 has the ladder.
- **Few words on a screen, and the usual ones.** A button says “Undock”, not a whole sentence. Someone who knows GitHub or Linear understands it at a glance.

When a rule and this page seem to disagree, stop and ask why. The rule is there to serve the idea.

## Find your job

Start at 1. Use the table to find every section your change touches. Finish at 16.

- **Choice.** Check the questions in order. Stop at the first yes for that decision only. Carry out its instructions, then continue with the other decisions.
- **Do all of these.** Complete every applicable step. A page that changes a table needs both lists.

| You are going to… | Go to |
|---|---|
| Start any change or cross a domain boundary | 1. Look first · 2. Ownership |
| Change an Api, a filter or access to a record | 3. Api · 4. Access |
| Build or change an extension, or what one can do with the journal | 19. An extension |
| Give a plugin something to use, or change how one is run | 20. A plugin |
| Add or name a class, listener or agent tool | 5. Classes · 6. Tools |
| Change a record or table | 7. Writes · 8. Migrations |
| Start an agent, or add a way in, a place or a program for one | 9. Agents, “How an agent starts” |
| Tell an agent something, hold it back, make it wait or wake it | 9. Agents, “States drive an agent's behaviour”: always a state |
| Change an agent, its state or where it runs | 9. Agents |
| Add an endpoint or change what a page loads | 10. Requests · 11. Pages |
| Let an action ask for the password first | 10a. An action that asks for the password |
| Change a setting or menu | 12. Screens · 13a. Words on a screen |
| Write or change any word: for a user, an agent or in a skill | 13. Words · 13a. Words on a screen |
| Build or change a piece drawn on a screen: code, a path, output, a bar, a status, a count or a button, or write Vue | 12a. Screen pieces · 17. Code style |
| Fix a finding, apply a repeated change or run a command | 14. Rules and tools · 15. Commands |
| Write or change PHP | 17. Code style |
| Add or change what runs at a tool, a message, a page, an event or a clock | 18. Performance, down its ladder |
| Choose tests, verify behaviour or commit | 16. Proof and finish |

## 1. Look first

**Do all of these**

1. Trace the route, tool or event through its callers to the class that decides the result. Read the owner’s `*Domain.php`, the closest working example and its tests. Look for an existing scope, policy, filter or component before writing a line.
2. Name the owner, what must keep working and the test that proves it. Add missing coverage before moving behaviour. Keep callers working at each step. For example, read `PinMessageLinksTest` before changing how `PinMessageLinks` orders the links in a message.
3. Check existing folders and lockfiles. Get approval before adding a top-level folder or changing project dependencies. Use the installed package versions. Check their documentation with `search-docs` when available. Record necessary design choices with their reasons. When the owner settles a rule, update the guideline in the same change. Make `AGENTS.md`, which every agent reads, anew with `composer guidelines` and commit both; never edit that file by hand.
4. Do the work yourself, or hand it to a subagent: you never have to. When you do hand out tasks, give a subagent a bunch that belongs together at once, with `tasks_assign_many`, so it goes on without waiting for you. It makes one commit per task, tests three to five of them together and reports once per batch.

## 2. Decide who may know a subject

An extension’s domains keep these borders too: section 19.

`app` must work without the domains. Keep domain names and knowledge out of it. Agents and Inboxes in `domain/Core` always run and may require only core domains. `DomainRegistry` loads them and the enabled domains in `config/journal.php`. A lower layer is the one that must still work when the other is gone. Keep each domain’s code, pages, texts and tests in its folder.

Inside `app` a layer uses only what stands below it: `Engine` at the bottom, then `Drivers`, `Mcp` and `Http`. When a lower one needs something of a higher one, move that small type down, or let the lower one define a contract the higher one fills in, as `ToolIndex` does. `AppLayerValidator` refuses the rest.

**Choice for each reference.** Read both domains’ `dependencies()`. Decide for the smallest class that actually needs the subject. Trace both required and optional links back to the caller. Neither kind may form a cycle.

1. **Are you identifying who acts, owns or holds a record?** Use `Actor` or the actor id. Ask `CurrentActor`, `ActorResolver` or `JournalOwners` in `app/Engine/Actors`. Check journal ownership with `JournalOwners::includes`. Store a single owner with `BelongsToOneActor` and a holder with an assignment. Never use the `User` model in a domain.
2. **Are you referring to your own domain?** Read local models through scopes and dispatch local commands. A domain never calls its own Api, including in its pages, tools, states and handlers.
3. **Would this link create a cycle?** Move the work to the domain that knows both subjects. If the lower layer needs an answer, use the contract described in step 4.
4. **Must this particular class still work when the other domain is off?** Keep the required code independent. Where it needs contributions, the reader defines a contract in `Contracts`. The higher layer implements it as an extension. Ask the injected `Journal` for `extensions()` and handle an empty list. Chat reads `ChatRecordSource`. Plans supplies `ChatPlanSource`.
5. **Is the other domain a core domain?** List it directly as `required`. You can name its subject.
6. **Would the whole calling domain lose its main function without the other domain?** List it directly as `required`. You can name its subject.
7. **Can the entire class disappear when the other domain is off?** List that dependency as `optional`. Mark each dependent class, including callers, with `#[RequiresOptionalDomain(...)]`. Register it normally. `IntegrationsDomain` registers `IntegrationsCard`. Its `#[RequiresOptionalDomain(ChatDomain::class)]` makes it disappear with Chat. Never check a switch yourself.

If neither kind of dependency fits, move the work. Ordinary words, such as chat and task, are free everywhere. What the code knows is not. `DomainRequirementValidator` refuses a class, model, event, table, route, text, setting or record id of a domain you do not require. It also refuses a contract about a record that only the other domain fills in. Only the domain registration and marked classes may know an optional domain. Renaming repairs nothing.

A lower domain may take an optional input about a foreign subject when it hands it to an extension unread, such as the `task` argument of `DispatchAgentData`. It never decides anything about that subject.

Ask the engine's public contracts for accounts, runs and processes. A test that uses an optional domain marks its class
with `#[RequiresOptionalDomain(...)]`, and the owner lists that domain in `dependencies()->optional`. Put tests that
exercise several unrelated domains in the shared `tests/` folder.

## 3. Decide whether to change an Api or filter

Inject the other domain’s `Contracts/*Api`. An Api is a way in. Each of its methods is one of two things: a general find, which takes filters and a format or an id (`findMany`, `findFirst`, `exists`, `findById`), or a whole action, which dispatches one command and asks nothing else. A filter says which records, a format says how much of each, and both fix their own columns and conditions. The caller gives values, never a column, a relation, an operator or a closure. A filter for a certain kind of record is made and offered only by the domain of that record, also in an extension; the general ones stand in `app/Engine`. Do you need another condition? Ask for a filter there (rung 4 below), and never write one for the records of another domain. Use the owner’s public contracts and events. Its models, commands and helpers stay private. A menu, form or policy may name a foreign command or model as an address, as in `PageActionData::ofCommand`. Never build, dispatch or read it yourself. **Before any change, state the caller, the rung that allows the change and the code that proves it.** Read the implementation, `ResourceApi`, the record contract, `*Filters` and all callers.

**Choice for each proposed operation**

1. **Would this change leave the operation with no outside production caller?** Omit the operation or remove it. Test setup does not count. The example extension in `tests/Fixtures/Packages` does count, as it stands for the extensions of others, and no other fixture does.
2. **Can the caller get the result from a link, an event or an existing find?** Use it. Read ids with `findById`, `findOrFailById` or `findManyById`. For loads or conditions use `findMany` with bounded filters. Combine results in the caller, as `DispatchAgentHandler::receiptOf` combines projects and agents.
3. **Does the proposal decide something specific to the caller?** Reject it, even inside a filter. The caller combines filtered finds and makes its own decision. Chat chooses when progress refreshes in `ShowStartedAgentWork`. Start again for each missing record fact.
4. **Can an existing find give the result with one more fact, condition or load?** Extend the record contract or immutable filter as shown below. Keep the find.
5. **Is a general find missing for this kind of record?** Is it a second kind of record of the domain? Give it filters of its own and one find that takes them with a `ResultFormat`, as `InboxesApi::findMessages` does. The question of one caller is never a method: it is a filter, a fact, or work of that caller.
6. **Does one registered command of this domain perform the whole requested action?** Dispatch that command alone and return its result. Leave internal steps private. `InboxesApi::archive` dispatches `ArchiveInboxCommand`.

The engine has front doors too. A domain reads accounts through `AccountsApi`, runs through `DriverRunStore` and processes
through `ProcessReader`, never with a query on a model of `app`. `EngineQueryValidator` refuses one; its list of what is
left only gets shorter.

Otherwise leave the Api alone. Never call a third domain inside it. Return record contracts or values. Never expose models, relations, queries or commands. `ApiMethodValidator` refuses every other method, whatever its name. One that has to stay stands in its `EXCEPTIONS` with the reason, as `InboxesApi::send` does. `DeadCodeValidator` refuses a method that neither another domain nor the example extension calls. A test opens an inbox with `SeedsInbox::openInbox`, never through a method kept for it.

| For rung 4 | What to add |
|---|---|
| An ordinary fact | Expose a property such as `$inbox->ownerActorId` on `InboxContract`. |
| A selection | Chain a model scope as in `InboxFilters::writableBy($actor)`. |
| A requested load | Pair each `with…` filter with a record method. For example, use `InboxFilters::all()->withMembers()->only($id)` and `InboxContract::memberActorIds()`. The Resource method throws `RelationNotSelected` if the load was omitted. |

## 4. Guard access

**Do all of these**

1. Guard every private page, controller, dialog and tool. When access varies by actor, declare `#[Policy]` on the entry. For example, `ChangeProjectDockerTool` declares `#[Policy(Project::class, Authorize::Update)]` for `projects_docker`.
2. Inspect the call to the policy. Today `CommandTool` and `AuthorizeRequest` pass records to Gate for record actions. Keep the signature Gate calls, such as `ProjectPolicy::update(Actor $actor, Project $project)`. Take the id there and pass it to the access decision.
3. Use ids in direct checks, like `ChatPolicy::write`. Change a policy and its callers together. Never add a class that turns a policy into a list of allowed ids.
4. Treat an unreadable record as missing. Select the viewer’s rows before searching, counting or paging. Prove allowed and refused cases, as in `ChangeProjectDockerToolTest`.
5. Mark a command that a button or form runs with `#[PageCommand]`, and name the policy of its record on it with `#[Policy]`. Use `PageAccess::Everyone` only for work all users share. Say with `PageOutcome` where the user is once it is done: on the page of the new record, on that of the changed one, or on the list after a delete. An unmarked command is not found from a page.
6. Let a tool that only reads say who may use it too. One that reads a record declares `#[Policy(…, Authorize::Read)]`, as `ReadPluginReleaseTool` does. A list has no record to ask about: its query selects the rows its actor may see, and counts only those. A summary that leaves out what the actor may not see is itself readable, as in `ReadAutomationTool`.
7. A record belongs to the agent that made it: that agent, the agents above it and, for a record of a user, the agents of that user change and delete it. The agents below it find and change it as their own, and never delete it. Every other agent reads it, and is told whose it is. Memories, tasks and profiles are not passed down like that: a memory is personal, a task is given, and a profile says what an agent may do.
8. Give the policy of such a record `OwnedRecordPolicy` as its base, as `DocumentPolicy` does. A model with a tool and no policy says why with `#[WithoutPolicy('…')]`.
9. Let an action that takes away more than one person can bring back, or that runs somebody else’s code, ask for the password first: section 10a.

## 5. Add and name a class

The names a class of an extension has, and where it stands, are in section 19.

**First look whether Laravel already has it.** Before you write any new class, helper, script or setting, search the documentation of Laravel and of its packages here (Octane, Reverb, Inertia, MCP) with `search-docs`, then their code in `vendor`. When one of them does it, use that, also when it does it a little differently. Write your own only when none does, and say in the commit what you looked for. Four that were built for nothing: a buffer for broadcasts, where a queue connection named `deferred` sends them after the answer; a script that adds and removes workers, where Octane has `--workers`; a retry of our own, where `DB::transaction` takes `attempts`; and live values sent by hand, where `Inertia::broadcastProps` does it.

**Choice of home**

1. **Can the intended caller already do this with existing code?** Reuse it. Let callers supply differences. Never branch on who called.
2. **Would one small change let you reuse it?** Make that change separately and move the original caller onto it too.
3. **Is this an independently registered entry such as a tool or listener?** Give it its own class, even with one caller. An agent still needs a tool for an existing command. Use the registration table below.
4. **Is this one step private to one caller?** Make it a method there.
5. **Do two production callers share this work?** Put one class beside the subject. A test fake never counts as a caller.
6. **Does this work have a duty of its own?** Give it a class beside its subject. For example, `TextFileDisk` owns the file operations for texts.

| Entry | Where to connect it |
|---|---|
| A model, command, tool, root state, page or extension | Add it under its kind in `#[Registers]` on the domain or `App\CoreClassRegistry`. Declare fixed facts with attributes. |
| A reaction to another domain’s event | Map the event to the listener in `listeners()`. `ChatDomain::listeners()` maps `MessageCreated` to `PinMessageLinks`. The listener dispatches Chat’s commands. |
| A chat card | Give the record one `RecordCard`. For automatic docking, yield a job with `DocksNewRecord`. Mark both for optional Chat. See `tests/Fixtures/DockCards`. |
| A script word | Give the word one class with its name in an attribute. Put it with its subject if the domain knows Scripts. Otherwise put it in Scripts only when Scripts knows that subject. |
| Work following your own write | Keep it in the handler or a state. Raise only your own events. Never add a listener for your own event. |

**Choice of name.** Check the owner’s folder and its siblings. Read the `plain-english` skill when available.

1. **Does the owner already name the thing?** Keep that word. The code calls what runs an agent a driver.
2. **Does a sibling have the same role?** Use its noun and verb. A reader reads. A filter names what it selects.
3. **Is the name new here?** Use an ordinary noun for a class, a verb for an action and the past tense for an event. Use a question for a boolean and `Id` or `Ids` for identifiers. Read the call aloud. Check `NameGrammarValidator` and `tools/refactoring/naming/forbidden-words.txt`.

A class ending in `Reader` gives one typed answer. Use `Reader<Answer>` for `read()` or `PageReader<Answer>` for
`read()` and `reloadSignals()`, and pass a page reader to `#[DataResolver]`. A subject reader takes its typed subject
in `read($subject)` and may add `readMany($subjects)` for the same answer in a batch. Name any other class for its job.

## 6. Give an agent a tool

Create a class with `#[Name('<subject>_<verb>')]` in the domain’s `Mcp/Tools`. List it under `tools` in `#[Registers]`. Choose its base, then update every instruction and skill naming it and add its test, with the tool as its `#[TestSubject]`, in the same change.

**Choice of base**

1. **Does the tool run several independent actions?** Extend `JournalTool` and dispatch one command for each item, as
   `agents_dispatch_many` does. Return each item's result. One that fails never undoes the others. Any network work runs
   outside every transaction.
2. **Does the tool change anything, even as a side effect of a read, such as noting who opened a record?** Extend `CommandTool`, name the command in `$command` and declare the schema. Override `commandFor()` only for a necessary lookup. `BuildToolkitImageTool` exposes `toolkit_images_build` and sets `$command` to `BuildToolkitImageCommand::class`.
3. **Does it list records?** Extend `IndexTool` like `IndexToolkitImagesTool`. Supply the query and the item shape.
4. **Does it read one result and leave everything as it was?** Extend `JournalTool`, like `PlanOverviewTool`. Declare the input schema, check access and return the requested values.

**Does a call need a second thought first,** such as one that deletes for good or costs much? The tool implements `Confirmable` and only gives the question for that call. The base asks it before anything is done, and `journal_confirm` runs the call with the agent’s answer, which a tool that is `KeepsAnswer` keeps. What reads, searches or messages never asks.

A tool that writes outside the journal, such as `FolderWriteTool`, waits for another machine: it runs no command, as the transaction would stay open meanwhile and a repeat would write twice.

Work that only fetches what the tool gives back changes nothing. `FolderReadTool` asks the user’s machine for a file through a queue and stays a read. Starting or stopping work the user can see is a change, and gets a tool of its own. A tool marked `#[ToolUse(ToolType::Read)]` never makes a command.

The chat makes words for a tool from its name. When those are wrong, give the tool its own from the language file: `#[UseWords('projects.mcp.tools.folder_write.done')]`.

## 7. Change a record

**Do all of these**

1. Give each action one command. Put ids on the command with `#[Target]` or `#[Child]`. Let the bus bind records. Lock nothing before it is written: a command that meets another is done again, so a handler does nothing outside the database. Use `AuthenticatedCommand` when the actor matters. Keep input values and validation in Data.
2. Use `Option` for absence, never `null`. Wrap vendor values on entry. Put optional `Option` parameters last and default them to `new None()`. For an optional column, use `ClearableOption` and empty it with `clear()`. Use an enum for a third answer to a yes or no.
3. Put the command first when `handle` takes it. The handler calls the model. Never repeat a check or a lookup the model or bus already performs. Put records first and Data last in model constructors, as in `Note::create`. Let the model check its rules, change its own rows and raise one event. Parents create their children. Reuse relations and scopes for reads. Use generated link setters and getters. Store a foreign id only on the side that requires its owner.
4. Keep one action in one transaction. If several domains must succeed together, mark the joint command `#[Atomic]` like `DispatchAgentCommand`. Its handler calls the other Apis. Send jobs and events after commit.
5. Let work outlive what can go wrong around it:

   ```php
   #[DisplayOnly]   // a card or mark: when it fails that is logged, and the change stands. Only when nothing is lost without it.
   final readonly class MarkNewPlan implements Job {}

   #[RunEvery(1)]   // work a lost worker left behind: store what is unfinished, resume a bounded number each time.
   final class ResumeStorageWork implements BusMessage, ShouldQueue {}
   ```
6. Give a record people can mention its words, and what finds it: `#[Mentionable(['comment'], ['number' => ColumnMatch::Number])]`.
7. Use `JournalData` for values sent or stored and `JournalDto` for internal values. Only the model creates its `JournalResource` through `asResource()`. Never store a Resource. Regenerate derived code through section 14. See `resource-shapes`, `relation-api`, `scope-stubs`, `data-builder` and `composer models:docs`.

| Value | Construction |
|---|---|
| Data or Resource | Use `::from` or its own `new` method. Without values write `::from()`, never `::from([])`. Pass plain column values for the cast. For ten or more fields use `#[Buildable]` and its generated builder. |
| Dto | Use `new` with readonly properties. Compare values with `equals()`. |
| A fixed set of choices | Use the same enum in code, columns and events. Use `ComparesSelf` for comparisons. |

Fields that belong together are a typed class: never read a property of ours by a key written in the code. Data from
outside stays in the class that takes it in, marked `#[RawData('…')]`, and only that class reads it by key.
A map whose keys are names from the data, such as an actor id, is marked `#[KeyedByName('…')]` with what the keys are.
A map with a few known keys is no such map: it becomes a class.

## 8. Change a table

**Do all of these**

1. Check Git and `tests/Architecture/shipped-migrations.txt`. Never edit, rename or delete a pushed or listed migration. Never change its saved digest. A server that already ran it will skip it.
2. Add a migration dated after the latest, even for an index requested by `ScopeIndexValidator`. For a conversion from blank text to a nullable column, use `BlankTextMigration`.
3. Copy or repair existing data before dropping tables or tightening constraints. See the Profiles migration `2027_01_02_110000_move_toolkit_selections_to_images.php`. It creates images from selections and links profiles before dropping the old tables.
   Data the journal no longer offers may go. Only the owner decides that. Say it in the name of the migration, as `drop_reminders_table` does, and prove with an upgrade test that the rows and the links to them are gone.
4. Prove both a fresh install and an upgrade with existing rows. Check the saved choices afterwards.
   Let it run beside the installed version, or every page waits while it runs. A column has a default or may be empty. An
   index is made `online()`, with `$withinTransaction = false`. What `MigrationCompatibility` cannot see by itself, such
   as a new function, says so with `#[RunsBesideOldVersion('…')]`. A code rule refuses a new migration that would hold
   the pages. One that truly has to says why with `#[HoldsRequests('…')]`. It never writes a value to an existing column
   that the installed version doesn't know. Rename or drop in a later update than the code that stops using it.
5. Before committing, preview `php tools/refactor list-migrations`. Read the diff and run it with `--apply`. `ShippedMigrationValidator` checks names and contents.

### A table that grows by itself keeps only its newest rows

Steps, commands and log lines come in all day, without a user who asks for each. Never keep them by age: keep a number of them, as a setting, for the whole journal together. Only the history of automations is kept per automation, so one that runs every minute never pushes out the others. Points of a chart over time, such as the health of each hour, are kept for the time the chart shows.

1. Let the model implement `Prunable`, like `Process`. `prunable()` gives the rows that may go, the newest first. Leave out each row something still needs, such as a command that runs. `#[KeepsNewest]` names the setting that holds the number.
2. Name the model among the `extensions` of its domain, and declare the setting there. `RecordPruner` deletes the rest every five minutes.
3. A model that keeps every row, such as what a user wrote, goes in `GrowingTableValidator::KEPT` under its reason.

## 9. Change how an agent works

The agent keeps its identity and work when it changes drivers. Only name a driver where a user chooses one or signs in. Ask the driver for capabilities. Never branch on its name.

Chat and Delegation only name the machine that was chosen, as `OnMachine`. Terminals checks who owns the machine and the files, and Projects sends and returns the branch within the selected project.

An agent another agent started is an agent with a parent, and nothing else. Never write a rule, state, class or setting that asks whether an agent has one. In code the agents it started are its children, what they do for it is work, and one its driver runs by itself is native. The word subagent is for the screens and for agents, and in code for the drivers alone: `app/Drivers` and the folders `Subagents`.

**Choice for each decision**

1. **Are you handing over a task?** Check for an explicit assignment, such as the `task` argument in `DispatchAgentData`. A mention in a message, brief or link never assigns it.
2. **Are you choosing a model or effort?** The profile describes the job. Its model and effort are defaults. Let `AgentChoice` apply the explicit choices and validate them against the provider.
3. **Are you starting a process?** Follow the run and its account. Use `DriverRun::processDriver()` for the launcher. `StartProcess` gets it through `Process::processDriver()`. A local agent’s children run headless on that same machine, except one started with an image: that one runs in a container. Give a writer a separate worktree.
4. **Are you showing where an agent works?** Read `worksInAgentContainer` on `AgentContract`. A headless driver can run locally.
5. **Are you showing session information?** Read only a bounded tail of the transcript. Show a context percentage only when the driver reports it.

When a change of your domain renews the files agents get, name its events on the domain, such as `#[Publishes(UserInstructionEvent::class)]`. The engine makes the files again.

For a new driver, look up the provider in `AccountProviderRegistry`. Define keys once for storage and transport. Let the user choose a supported wake method. For a container run, keep the agent’s container across turns. Replace it on image, account or folder changes and stop it when the agent goes offline.

### How an agent starts

One command starts every agent: `StartAgentCommand`. Its caller says **where** and **with what**; the driver of that place
decides **how**. `AgentStartValidator` refuses a second way.

| Who | Decides |
|---|---|
| The caller, such as `DispatchAgentHandler` | The place, and what the agent starts with: provider, model, effort, role, and the account when one was chosen. It calls `AgentsApi::start` for a new agent and `AgentsApi::resume` for one that goes on. |
| The start driver of the place, such as `MachineStartDriver` | The program, the account when none was chosen, and what has to be opened there. `prepare` checks everything and refuses before anything is written; `start` opens it, such as the run on a machine. On the server nothing is opened: the first message starts a turn. |
| `StartAgentHandler` | The order: it finds the one driver that accepts the place, makes the agent and its inbox, lets the caller set it up, and starts it. All in one transaction. |

```php
// AgentPlaceChooser::near: beside the run of the one that starts it, in a copy of the project when it changes files
return new BesideRun($place, $mode->is(WorkspaceMode::Worktree));

// DispatchAgentHandler::startAt: the agent starts there, whichever driver takes that place
$started = $this->agents->start($place, $choice->driver, $choice->model, $choice->effort, $role, role: new Some($role));
```

**Choice: what do you add?**

1. **Is it a new way in, such as a button or a tool, at a place that exists?** Name that place and call the Api. Nothing else
   changes.
2. **Is it a new program at a place that exists?** Give it a driver in `app/Drivers` and let its `AccountProvider` name it, as
   `agentDriver()` does. No start driver changes.
3. **Is it a new kind of place?** Define an `AgentPlace` with what only that place needs, and one `AgentStartDriver` that
   accepts it. List the driver under `extensions` of the domain that owns the place, as Terminals does with
   `TerminalStartDriver`.

Never fall back on another place: a place no driver accepts is refused. Never look at the name of a program or a provider in
a start driver: ask the provider, as `worksOnOtherMachines()` does. A start that can be sent twice, such as after a lost
answer, gives the first one again: keep what recognises it, as `TerminalRegistration` does, under a unique index and never
behind a lock. An agent that a program starts by itself comes in through the same command, at the place `ObservedInRun`.

### What an agent reads, and when

The journal puts nothing in the context of an agent at the start of a session or after a compaction. Every domain and
extension could add to it, and Claude Code and Codex cut a long text off without a word. An agent then goes on without
what it needs. So the agent gets one fixed line that sends it to its overview, and reads the rest itself.

| What | When the agent reads it | How a domain adds to it |
|---|---|---|
| **Overview**: what the agent has, to go on as the same agent | at every start and after a compaction, whole and in one answer. It opens with how to write, then the project, the task and the plan the agent works on; its memories come after them | an `OverviewSection` with a `priority()` |
| **The journal**: what the journal is, and a few lines on each small part | at the same moments, as a skill | a file in `resources/instructions` |
| **A required skill**: how a large part works, such as tasks | at the same moments | `resources/skills/<name>/SKILL.md` with `required: true` |
| **The skill of a tool**: how a part works that not every agent uses | before the first use of a tool that makes or changes something there | `#[RequiresSkill('<name>')]` on the tool or its base class; `SkillsRootState` adds the skill to what the agent has to read |
| **A skill with triggers** | once since the start or last compaction, when one of its conditions is met | a `Trigger` with `#[TriggeredOn]` in `extensions`; `#[TriggerInput]` on its condition gives the form on the page and the schema of `skills_create`. Built-in words are a `triggerWords` language key |

Skills, automations and scripts use one set of triggers. An automation waits for a `RoutedTrigger`, or for what happens
to an agent of its chat; a script word is bound to a trigger with `#[ScriptBinding]`. Never list them a second time.

A message counts only when it is shown to the agent. Words match whole and with their plurals, in all installed
languages together. A condition before a tool stands on the card that Rust answers from. A trigger an agent set holds
for that agent until a user shares it. Only `SkillsRootState` adds the skills to read, and reading, searching and
answering stay free.

**Do all of these**

1. Never yield a `ContextLine` at `SessionStarted` or `SessionResumed`, and never write there in another way. Only `AgentsRootState` gives the `StartLine`; any other line is left out and logged. What has to reach the agent goes in the overview, or waits for its first tool.
2. Never put in the overview how something works. That is a skill. Only `PlainLanguageSection` stands there, first: every agent writes plainly, in the language of its user, also to other agents.
3. The task in focus is the one the agent started last. `TasksRootState` keeps it, and `PlansRootState` keeps the plan the same way: read them with `TaskFocusReader` and `WorkedPlanReader`, and never work them out again from what changed last or has the lowest number.
4. Never shorten what an agent has. A memory, the task in focus and the running plan come whole, but for the ended tasks of that plan: each phase only counts them. Every other list can grow without end: give its first lines, twenty at most, and a last line that counts the others and names the tool that reads them.
5. Mark a tool with a long answer that has to arrive whole with `#[WholeOutput]`. Claude Code reads that mark. Codex has one limit for all tools, `tool_output_token_limit` in the settings the journal gives it.
6. Keep reading, searching and messages free of any skill.

### States drive an agent's behaviour

**An agent is driven from a state, and from nowhere else.** To drive is to tell an agent something, to hold it back, to let it go on, to make it wait, or to wake it for that. No other class does any of these, however small, however quick and however rare: no listener, job, controller, handler, model, tool, support class, script or scheduled round, in the journal and in every extension. When a class of yours wants to reach an agent, it raises an event, and the state answers that event.

| You want… | It goes in | Refused |
|---|---|---|
| to tell an agent something with its next step | the root state of your domain: a method with `#[ForActor]` that yields a `HeldLine`, or a `ContextLine` in answer to its hook | any class but a state |
| to tell it to an agent that does nothing, so it starts | the same method, which yields a `WakeLine`, as `CommentsRootState` does | a job, listener or handler that keeps a line or starts the agent with it |
| it to do something first, such as reading | a state of its own that refuses until it did, as `ReadSkillsState` | a sentence in a brief, a card or a message that asks for it |
| it to wait, such as while work is paused | a state of its own that leaves when the wait is over | a check in a tool or a command that only this agent meets |
| a tool refused | the `ToolRuleSource` of a state | an exception, or an answer of the tool that says no |

**A sentence is not a state.** An agent may skip what a text asks, and a cheap model does. When it matters that it happens, a state holds the agent to it.

**What is not driving**, and stays out of a state: starting an agent, giving it a task, ending its turn or its copy, a line that waits for a free place, and a rule of a record that holds for everybody, such as a task nobody may complete yet. That is work of your domain: a handler, a listener or a policy does it.

A line is for the agent of the state that yields it. To reach an agent, a class raises an event that names it, such as `HealthAlertNoticed`, and the root state takes it with `#[ForActor]`. The engine alone takes a `WakeLine` or `HeldLine`, and no Api gives a line. The example extension does this in `NotesRootState`.

`AgentNoticeValidator` refuses the commands that keep a line, and the event that says one is kept, anywhere but where the lines of states are kept, also in an extension. `StatePushValidator` finds each class that puts a state on a stack.

Everything the Journal makes an agent do, wait for or leave alone is a state. Each agent has a stack of them. At the bottom stands one root state per domain, which stays. On top come the states for what counts now: a message to answer, a skill to read, a check that must pass.

Every hook of the agent and every event goes down the whole stack, the newest state first, to the last one. A state can do four things with it: tell the agent something (`ContextLine`), allow or refuse (`StateResponse`), dispatch a command, or push another state. The topmost state that allows or refuses decides whether the agent goes on, and the ones below still get the hook. When it refuses, the agent sees the refusals of all states in one numbered list. A state that is finished leaves the stack by itself.

This is the heart of `ReadSkillsState`, without its reason and its small helpers. `SkillsRootState` pushes it when a session starts. It holds its own progress, and leaves once everything is read:

```php
#[State(AgentActorType::class, 'skills.read', uniqueBy: new Some([]))]
final class ReadSkillsState extends ActorState implements ToolUseCounter
{
    use CountsToolUses;

    /**
     * @var list<string>
     */
    public array $unreadIds = [];

    public function behaviours(): array
    {
        return [new ToolUseCountdown($this, $this->limit(), $refusal)];
    }

    #[ForActor('readerId')]
    public function onSkillRead(SkillRead $event): array
    {
        if ($event->readerId === $this->actorId) {
            $this->forget($event->skillId);
        }

        return [];
    }

    public function isFinished(): bool
    {
        return $this->unreadIds === [];
    }
}
```

**Choice: where does this behaviour go?**

1. **Is it something the agent has, such as its tasks, that it needs to go on?** Give an `OverviewSection` in `extensions`, like `NoteOverviewSection`, with a `priority()`: the higher, the higher it stands. Another driver goes on with nothing else.
2. **Does a state already hold this obligation?** Change that state.
3. **Must the agent do, wait for or leave something until something else happens?** Write a state of its own. The root state of your domain pushes it.
4. **Do several states need the same reaction, such as counting tool uses?** Write a `Behaviour`, like `ToolUseCountdown`. The state keeps the progress.
5. **Is it work of your domain that does not steer the agent?** Then it is no state. Use a handler or a listener.

**Do all of these when you write or change a state**

1. Check the table above first: everything that drives the agent stands in a state, and only a state pushes another state.
2. Use one root per actor kind per domain. Give each separate obligation a child with its own progress. Two waits need two states. A finished child leaves before its parent.
3. Keep progress in the public properties of the state. They are saved with it. Never keep it in a side table, a flag or a static property.
4. Mark a state that can exist only once per subject with `uniqueBy`. It counts under one parent: the same key under another parent is a second state. Merge another push in `combine()`.
5. Use `StartWithHook` when the child must handle this same call, as in `ShellLineState`. Use `OnDelivery` for what holds only when the agent is shown the answer, as in `ValidateChangesState`: a state never notes a refusal beside giving it, as one below a state that allowed is not shown. A state also gets a tool or a stop another state refused, so it starts nothing there that needs the tool to run or the turn to end, except in `OnDelivery`. Group writes that must succeed together in `AtomicCommandBatch`.
6. Let every refusal tell the agent what it can do next. Keep reading and answering messages available. Preserve the stop limit and owner notice in `ValidateChangesState`.
7. Let `ProfileRootState` decide access from the current profile. Use `AddHiddenProfileAgentCommand` for internal agents and leave them out of every list and total where a user picks or counts agents. A list that accounts for what was used, such as the activity of an account, does show them.
8. Mark each method that takes an event with the property that names who it is about: `#[ForActor('holderId')]` for one actor, `#[ForActor('memberActorIds')]` for a list. Without the mark every actor that holds the state gets it, one command each. When the event names nobody yet, add the ids where it is raised. Still check that the event is for this state.
9. Test the state on its own, in the owner's `tests/States`: what pushes it, what it answers, and what makes it leave.
10. Say beforehand which tools a state refuses: implement `ToolRuleSource`, like `LogReminderState`. The journal reads the rules while the agent thinks, and a program in Rust (`rust/hooks`) answers its next tool with them. PHP handles the tool afterwards: the states first, then the event `HookCalled`. A listener follows a tool, and only a state refuses one.
11. Let a rule read only the public properties of its state. When it reads something else, name the events that change that with `#[StaleAfter(…)]`, as on `SkillsRootState`. A state that handles `ToolRequested` implements `ToolRuleSource` and uses `HasNoToolRules` when it only follows tools.

## 10. Give each endpoint a request

Give every routed page, floating card and controller action a distinct form request, even when it takes no input.
Mark the request and its extendable family base with `#[Scoped]`. Keep shared reads on the base and let
each subclass supply validation for its endpoint.

Declare a screen’s request with `#[PageRequest]` and type a controller action’s parameter with its request.
`ShareEndpointRequest` gives layouts and resolvers the same scoped instance through the family or intermediate base.

```php
#[Scoped]
final class NoteIndexRequest extends NoteRequest {}

#[Route('/notes', 'notes.index')]
#[PageRequest(NoteIndexRequest::class)]
final class NotesIndexPage extends NotesPageLayout {}
```

Preview repeated edits with `php tools/refactor endpoint-requests notes`. Test each affected verb and denied request.
Check that validation and record lookup run once when the page, layout and resolver use the same request.

## 10a. An action that asks for the password

An action asks for the password when it takes away more than one person can bring back, such as the whole journal or an extension with its data, or when it runs somebody else’s code, such as installing an extension. An ordinary delete only asks to confirm. The journal then keeps the request, asks in its one dialog, and runs it once the password is right. The page, the form and the button know nothing of it.

**Choice.** The first yes counts. All of them do the same.

1. **Is it a command a page runs by its name?** Mark the command beside its `#[PageCommand]`: `#[PasswordRequired('plugins.actions.approve')]`. The key names the action in the dialog.
2. **Does the dialog name what was sent, such as “Uninstall Ticket Board”?** Let the form request implement `RequiresPassword` and give the name in `confirmedAction()`.
3. **Has the endpoint a form request?** Mark it: `#[PasswordRequired('core.pages.settings.danger.factory_reset.title')]`.
4. **Otherwise** give the route the middleware: `->middleware(RequirePassword::named('teams.actions.close'))`.

**Do all of these**

1. Never check a password or put a password field in a form yourself. `OwnPasswordCheckValidator` refuses it, also in an extension; signing in and choosing a first password are its only exceptions. A mark anywhere else does nothing, which `PasswordMarkValidator` refuses.
2. Check what may be refused in the policy and the rules, not in the handler: those come before the password.
3. Only a request that changes something can ask, and none with files. An agent never gets through.
4. Test it with `ConfirmsPasswords`: `confirmPassword($this->post(…))`.

## 11. Build a page or tab

**Do all of these**

1. Let the server name the actions, text and values. Vue draws them. Give each section, tab, panel and open record a page and address. Use `#[Route]` for a standalone page. Extend the shared layout in `app/Http/Layouts` or its domain. Use `ListPageLayout` for lists and `stepsAbove()` for the path. Register the page in `pages` and follow section 10. Only search, filter and pagination belong in the query.
2. For a tab, extend the layout marked `#[ParentPage]`. Mark the child with `#[ChildScreen]`. For example, `StartedAgentFilesPage` extends `StartedAgentTabPageLayout`. `ChatDomain` registers the child. `ChildScreenRegistry` builds the tab list. The parent never names its children.
3. For a floating card, extend the page’s layout of cards, such as `ChatCard`, and mark the class with `#[ChildCard]`. Declare its values as on a page; they are read when the card opens. `badge()` gives the number and the mark on its button. Name one of its values in a reload with `valueName()`. `StartedAgentsCard` and `IntegrationsCard` are examples. The page never names its cards.
4. Put shared values on the layout and each tab’s own data on its child. Put **every value** of a page, layout, `AppContextData` and a domain’s `SharedPropsProvider` inside a closure, even a plain title or number. Keep the read itself inside. `sharedProps()` names such a class with `::class`; the journal builds it. Building the page asks the database nothing. A partial reload reads only the values it names.
   One read stands outside this: the request looks up the record of the address once, to refuse who may not see it and to give a missing page. Every other query belongs to the value that asked for it. Naming one record to look at, such as an earlier run with `testRun`, is a filter and may stand in the query.
5. Choose a type for each value below. Let `ChildPageReader` infer reuse from the common class, the class that supplies the value and its route parameters. Never add a manual mark or list of kept names. Leave shared content mounted without flicker or refetch.
6. Check both directions of the switch and a different record. Compare with full visits, then check partial reloads in section 16.

**Choice of value type.** Check `DataResolver` and the page that declares the property.

1. **Is the value requested only on demand?** Use `OptionalProp`. The Files tab opens without reading `$fileEditDetails`.
2. **Should the first read wait until after display?** Use `DeferProp`.
3. **Must an event refresh the value?** Use `LiveProp` with its reload signals. The Files tab updates `$childFiles` this way. When finding the signals reads data, delay both reads with `DataResolver::liveReadWithLateSignals`. Scope record-specific events with `#[PlacedIn]` and a `PlacedResolver`. `composer test:pages` fails for a value on the page of one record that loads again for a change of another. It also fails on the pages of chats, tasks, documents and accounts for a value that loads again for an event that never changes it: name the exact events, and tell a new group of events in `MakesPageEvents` how it happens. A value about several records takes `DataResolver::broadcastNamesAt`. A group with `#[RecordScoped]` is never sent to every page. A single line that changes, such as a step, comes in its own broadcast as `ChatStepShown` does, with no read.
4. **Does scrolling fetch the next page?** Use `ScrollProp`.
5. **Is one read enough for the client?** Use `OnceProp`, as for installation data in `AppContextData`.
6. **Is it an ordinary value sent with the page?** Default to `ClosureLazy|T`, where `T` is the actual type. Plain `Lazy` can read too early. Build the closure with `Lazy::closure(...)`. In `StartedAgentPageLayout`, `$childTab` comes with each visit. The live `$child` stays while the matching record is open.

The browser may keep a shared `LiveProp`, `ScrollProp` or `OnceProp` only while the defining route values agree. A redeclared value or narrower list must be read afresh.

## 12. Change a screen, setting or menu

**Do all of these for a web screen**

1. Read the `inertia` skill for pages. Use `search-docs` for the installed Inertia version when available. Use `inertia-vue-development` for gaps when available. Every piece drawn on the page follows section 12a, first.
2. Use Inertia with `<Link>` and generated routes. Share a record’s actions between its menu and reader. Supply actions through `PageActionHost`. Keep Delete last and confirm it. A form for one command posts to it. When a controller is needed, use `PageActionResponder` to return to the page.
3. Preserve open state on posts with `preserveState`. Give a post no `only`: `LimitActionResponse` answers it with the live values that listen for the events it raised, and with every ordinary value. So a value an action can change is a `LiveProp`, or stays small. Name values in `only` when the post must bring less or something it does not change, and keep errors. Put work for every visit in `useRouterMiddleware`. Reload just an open dialog through `useDialog().reload(...)`. A setting is edited in place, never in a dialog. Keep its controls where its value appears. Managing a list, such as the people of a chat, is no setting and may use a dialog.
   A switch that stays with one record, such as Docker of a project, is a setting of that record: it stands on the record’s own page. Giving something its first name during setup is no setting.

| When you need… | Follow this example |
|---|---|
| An editor or setup | Use `EditorPageLayout` for text. For setup, use `SetupStepPageLayout` and let `SetupRegistry` order the stages. |
| A dialog | Use `#[Dialog]` on the model or layout and `#[DialogComponent]` on the dialog. Keep it out of the URL. Give each step one `StepDialog` with `StepButtons` and a `NextStepData`. |
| A header with actions | In the header of a page the dots follow the title. In the header of a chat or a panel the actions stand at the right, then the dots, and last the button that opens or closes the panel. Use container queries. |

**A settings page draws nothing itself.** Every page below Settings, of the journal, a feature, a machine or an extension, is
put together from the pieces in `resources/js/components/settings`, so none can differ. Its own Vue file says only what is
in them. A missing look is a prop or a slot on a piece, for all pages at once.

| For | The piece |
|---|---|
| The heading of a page: its title, a line, its actions; `is-large` for one thing with an icon, such as an extension | `SettingsHeading` |
| A part of the page: its title, how many it holds, a line, its actions | `SettingsSection` |
| One setting, record or action: its name, a line, its control at the right; `href` or `is-button` when a press opens it | `SettingsItem` |
| A value that is only read, in a `dl` | `SettingsFact` |
| A form, a chart, code or a line of buttons; `is-tight` for a search field above a table | `SettingsContent` |
| A table | `DataTable` |
| A line of a list with columns of its own | `SettingsBand` |
| Nothing there yet | `SettingsEmpty` |
| A part that is on its way, in the room it will take | `SettingsLoading` |
| A choice that waits for Apply | `SettingsFooter` |

What always holds: each line runs from edge to edge; words and icons start, and controls end, 32 px from the edge and 16 on a
phone; an item is at least 60 px high with the same room above and below; the parts of a page show together, so nothing
moves. `SettingsPageLookValidator` refuses a line, a side padding or a heading in a Vue file of a settings page, and
`tools/settings-page-walk` measures every page in a browser before each update.

**Choice of setting owner.** Trace the code that reads the value. After choosing, read through `Settings` and show the control in place. See `SettingsPageLayout`.

1. **Does the engine read it?** Add a `SettingDeclaration` to `SettingDeclarationRegistry::engineSettings()`. For “Long process limit”, `ProcessQueue` reads `LIMIT` through `Settings::numberOf`.
2. **Does a domain read it?** Declare it in that domain’s `settings()`, as `ProjectsDomain` does for volume cleanup.

**Choice of menu**

1. **Are you extending an existing web menu?** Register a `MenuExtension` with `#[ExtendsMenu]`, as in `RecloneMenuExtension`. Use `withGroup` or `withForm` so Delete stays last.
2. **Is it a new web menu?** Register a `#[ContextMenu]` class. The server supplies `MenuData`, including labels, icons and actions. See `ChatMenu`. Pair a new action type with its executor in the domain’s `menuActions.ts`.
3. **Is it a terminal screen?** Define actions, keys and text in a `TerminalMenu` like `SwitchKeyMenu`. List domain screens in `extensions`. Follow the steps below.

For web menus, a selection or text field gets `TextMenu`. A marked target gets its own menu above the page menu. Otherwise use `PageMenu`. Attach a target with `data-context-menu` or `useMenuTarget`. A `LazyMenu` returns none if the subject disappeared.

**Do all of these for a terminal screen**

1. Use `resources/terminal/lib/menu.sh`. Call `keep_work_folder` before `run_screen`. The shell reads the status. A 0 continues, 1 goes back and 3 keeps the screen. Esc goes back. Ctrl+C stops the script and its work.
2. Show steps, the current step and percent complete or time elapsed. Check colour and plain output.
3. Regenerate screens needed offline with `php artisan terminal:files`.
4. Add a path to `InstallerWorld` or `JournalCommandWorld`, then follow section 16.

## 12a. Screen pieces

A screen piece is one component that draws something the reader looks at or uses: code, a path, the output of a command, a bar, a status, a count, a button. Shared pieces live in `resources/js/components`. A domain's own pieces live in `domain/<Domain>/resources/js/components`, and another domain reaches them through its `exports`. A piece used by one page stands beside that page.

**Say what it does first.** In one sentence, without its looks: “shows how many items you have not seen”, “shows code as it is written”, “shows a path so that its last folder always shows”. Search for that sentence and its words in `resources/js/components` and `domain/*/resources/js`, then read the first doc comment of each candidate. Most pieces say in that comment what they do. Never search for classes such as `font-mono` or `bg-bar-track`: the same job is drawn with other classes in other places.

**Choice of how to build it.** The first yes counts.

1. **Does one piece already do this job as it stands?** Use it, and let the caller give its values. `UnreadBadge` gives `CountBadge` its count and draws nothing itself.
2. **Does one piece do the job, but not in this place?** Widen it with a prop, an event or a slot. `StateBadge` takes `pulses`, `isStill` and `isQuiet`; `ProcessProgressBar` takes a slot for the words beside its bar. A new look for every place is a prop, never a copy. A look shared by all pieces is changed in the library.
3. **Do two places already draw it by themselves?** Write one piece beside its subject, and move every one of those places onto it in the same change. Leave no copy behind. The table below names the jobs that are drawn in several places today.
4. **Only then is it new.** Put it in `resources/js/components/<group>` when two domains use it, in `domain/<Domain>/resources/js/components/<subject>` when one domain uses it, and beside the page when one page uses it. Give it a test beside it, such as `resources/js/components/display/CountBadge.test.ts`, that checks what it shows: its words and numbers, not its classes.

**Buttons.** Use an existing button such as `PrimaryButton`, `DangerButton` or `SecondaryButton` in `resources/js/components/button`. A new one is built on one of these or on `BaseButton.vue`, never from classes alone.

**Messages.** Give every message from a person a bubble, as `ChatBubble` does in `domain/Chat/resources/js/components/display/ChatBubble.vue`.

**The one piece of each job.** Use the piece in this table. A job marked “several” is drawn in more than one place today: rung 3 applies when you touch it.

| Job | The piece | Path | Status |
|---|---|---|---|
| All code, in the chosen theme: numbered, marked, added and removed lines; `is-whole` for a whole file and `is-editable` to type in it | `CodeLines` | `resources/js/components/code/CodeLines.vue` | One piece; `CodeFile` under it is for it alone, and only it and `RichText` colour code |
| A code block of a text, with its language, colours and Copy | `CodeBlock` | `resources/js/components/reader/CodeBlock.vue` | One piece, built on `CodeLines` |
| Codes to keep, two to a row | `CodeGrid` | `resources/js/components/display/CodeGrid.vue` | One piece |
| A card that folds to one line, with slots for what a place adds to it | `FoldingCard` | `resources/js/components/display/FoldingCard.vue` | One piece; `CollapsibleRecordCard` in `domain/Chat` and `ProcessPanelCard` wrap it |
| A command and what it printed, in a terminal | `PrintedCommand` | `resources/js/components/terminal/PrintedCommand.vue` | One piece, but for `domain/Chat/resources/js/components/display/CommandOutput.vue` and `domain/Automation/resources/js/components/history/CheckOutput.vue`, which draw their own `<pre>` |
| A path on one line, its last folder always shown | `PathText` | `resources/js/components/text/PathText.vue` | One piece; `DashboardValueText` in `domain/Plugins` draws the same split by itself |
| A running process: its percentage, its words and a bar | `ProcessProgressBar` | `resources/js/components/feedback/ProcessProgressBar.vue` | One piece |
| A limit used up, with the time it starts again | `UsageBar` | `resources/js/components/feedback/UsageBar.vue` | One piece |
| The progress of a plan | `PlanProgressBar` | `domain/Plans/resources/js/components/progress/PlanProgressBar.vue` | Its own bar |
| A bar with a percentage in a dashboard or a finding | none yet | `DashboardProgress` in `domain/Plugins/resources/js/components/dashboard/DashboardProgress.vue`, `FindingBusyState` in `domain/Plugins/resources/js/components/findings/FindingBusyState.vue` | Several: each draws its own bar |
| The thin bar of a part that loads again | `LoadingBar` | `resources/js/components/feedback/LoadingBar.vue` | One piece |
| A state beside a record, such as Working or Blocked | `StateBadge` | `resources/js/components/feedback/StateBadge.vue` | One piece |
| How many items are not seen | `CountBadge` | `resources/js/components/display/CountBadge.vue` | One piece; `UnreadBadge` in `domain/Chat` wraps it |
| The number beside a tab's label | `TabCount` | `resources/js/components/tabs/TabCount.vue` | One piece |
| Where a guided flow stands: Step 2 of 3 | `StepBars` | `resources/js/components/feedback/StepBars.vue` | One piece |
| An empty list: a title and a text | `EmptyState` | `resources/js/components/feedback/EmptyState.vue` | One piece |
| A driver's logo | `DriverIcon` | `resources/js/components/icon/DriverIcon.vue` | One piece |
| A person's picture or initials | `ActorAvatar` | `resources/js/components/icon/ActorAvatar.vue` | One piece |
| Everything a settings page is made of: heading, section, item, fact, content, empty, loading | `SettingsBand` and the pieces on it | `resources/js/components/settings` | One set; section 12 says which is for what |
| One field with the button that sends it, in one frame | `FieldWithButton` | `resources/js/components/form/FieldWithButton.vue` | One piece |
| Confirming a delete | `DeleteDialog` | `resources/js/components/deletion/DeleteDialog.vue` | One piece |

**Vue rules for every piece**

- The type of a page says what is there on its first load. Only an `OptionalProp` and a `DeferProp` may be missing. Use every other value as it is, without `??`, `!`, `Required` or a `v-if`.
- A component is small: props for what varies, events for what happens and slots for what it holds. A prop never carries what the component can work out itself.
- The script stands in sections under their dividers: Types, Setup, State, Composables, Computed, Watchers, Lifecycle, Methods, Exports.
  Setup holds props, options and slots, emits, models and constants, in that order. Exports holds `defineExpose`.
  `php tools/refactor component-sections --apply` sorts it.
- A template nests at most six levels. Three or more conditions on one value are drawn by `SwitchCase`.

## 13. Choose words

Use the ordinary word in code, also when a domain is called the same. Section 2 says what a domain may know.

**Choice for each text**

1. **Is it a skill or instruction?** Keep skills and instructions as Markdown. How a domain works goes to every agent in one of two ways. A few lines are a section in the skill “The journal”: put them in the owner’s `resources/instructions`. A large subject, such as tasks or messages, is a skill of its own in `resources/skills/<name>/SKILL.md`, with `required: true` when each agent has to read it at every start. Never put either in the overview. Keep each domain’s text about its own tools. Use `InstructionFilter` to limit who reads them. Give a skill one job and at most 80 lines. Start with when to act and what to do. Name the exact tool. Use numbered questions where a choice is hard. Leave out schemas and internals. Update all affected instructions and skills in the commit that changes a tool. See `resources/skills/processes/SKILL.md`.
2. **Is it a prompt, notice or refusal for an agent?** Put it in the owner’s `lang/en/prompts.php`. Say what happened and what to do next, as “Write to an agent” below says.
3. **Will a user see it?** Follow section 13a. It goes in `lang/en/core.php` or the domain’s language file. Sort flat keys by where the words appear. Pass values as parameters and give counts their plural forms. Use `__()` in PHP and `translate()` in Vue. Terminal output also comes from language files.
4. **Is it only a developer error or log entry?** Keep it beside the code that reports it.

**Write to an agent.** Every text an agent gets follows this: the overview, a notice, a refusal, a prompt, a skill, an
instruction, and the description of a tool or a field. An agent reads it many times a day, and a cheap model has to
understand it at once.

1. Start with what the agent has to do or know. The reason comes after it, in a few words, or stays out.
2. Write short sentences in plain, everyday English, the way you would say it to a colleague. No jargon, no names of internals, no
   roundabout phrases.
3. Name exactly what is meant: the tool, the record with its id, and when it applies.
4. Leave out every word that can go without losing something. A detail the agent needs always stays.
5. When you shorten a text, its meaning stays the same: every condition, tool and value of the old one stands in the new one.
6. Read it once as an agent that knows nothing yet. Would you know what to do next? Otherwise write it again.

| Write | Not |
|---|---|
| Your task is in message 01J…, in inbox 01K…. | Your work is in inbox 01K…, its newest part in message 01J…. |
| You can no longer see your task? Read it again with `messages_read`: 01J…. | Its words are in 01J…. Unless you have them in front of you, as you do not after a compaction, read them before you go on. |
| One open task has no assignee. | Nobody has one open task. |

In a design, give the purpose and what always holds. Describe the user’s view before the code, then storage, existing pieces, work order and stories. Keep the plan and tasks in step. Each task describes the current state, change, tests and a result the user can check.

## 13a. Words on a screen

This holds for every word a user sees: a label, a button, a status, a description, an empty list, a notice, an error, a menu, the help and the terminal.

**Write what a good web dashboard writes.** A person who uses GitHub, Linear, Stripe or VS Code all day reads our screen without stopping at one word. Plain English on a screen means: the words everybody already knows from those screens. It does **not** mean a simpler word of your own in place of the usual one. “Compatible with your journal” is plain. “Fits your Journal” is homemade.

**Choice for each text.** The first yes counts.

1. **Does the screen show it already?** A spinner, a bar, an icon, a colour or its place may say enough. Then write nothing. A bar that moves needs no line that nothing is wrong.
2. **Has the thing a name in the journal?** Use that name: the table below, then the language files.
3. **Is there a usual term for it on the screens named above?** Use exactly that one, also when it is longer or sounds technical: Compatible, Permissions, Authentication, Dependencies, Deprecated, Environment variables, Archive.
4. **None of these?** Take the shortest ordinary words. A new **name** for a thing is the owner’s to decide: ask before you build it.

Then take it through these three, each time:

1. **Take out the words in between:** the, a, an, it, its, your, yourself, there is. A button, label, status, step or heading has none of them: “Applying update”, not “Applying the update”.
2. **Do two words do the work of the sentence?** Then they stand there alone: “No active agents”, not “No agent is at work right now.” Only a description and an error may be a sentence, and then one.
3. **Read it as if it stood on GitHub’s settings page.** Would anybody stop at it, or smile? Take the usual term after all.

**Changing a text, or adding one?** Go over every other text of that screen with the same eye, and change the same word on every other page too. Make a list of old and new words, and have whoever gave you the work read it before it goes in. Read alone, without the screen around it, a homemade word shows at once.

| Text | How it looks | Right |
|---|---|---|
| Button | a verb, with its object when needed; three words at most; no dots | Save · Install · Add machine |
| Status | one or two words | Running · Queued · Failed · Not compatible |
| Status with a detail | the detail behind a dot in the middle | Running · 5 min |
| Label, heading, column | a noun, never half a sentence | Permissions · Members |
| Description | none, or one short sentence that helps to choose | Agents can open these addresses. |
| Empty list | “No … yet”, and the button that adds one | No machines yet |
| Work that goes on | the verb with three dots, or the verb and its object | Loading… · Applying update |
| Placeholder of a field | what belongs in it, as a noun | Goal, background, links |
| Choice | the answer itself, never a sentence about it | Other · Select all that apply |
| Error | what failed, then what to do | Couldn’t save. Try again. |
| Confirmation | the action with the name of the record, then what is lost | Delete “Notes”? This can’t be undone. |

Capitals: only the first word and names. No exclamation marks, no “please”, no “successfully”.

**Never on a screen**

- A phrase of your own, a comparison or a word with feeling.
- What nobody asked: that the work goes on, that nothing is wrong, how it is done behind the screen.
- The names of internals, such as a worktree, a hook, a waiter or an id.
- A sentence where two words do, or a word in between that could go.
- A button that talks to the person or about them, such as “Fill it in yourself” or “Yes, it is done”. It names what happens.

| Write | Not |
|---|---|
| Compatible with your journal | Fits your Journal |
| Off · Not compatible | Off: doesn’t fit |
| Pin | Keep it here |
| Reports | Hand-ins |
| nothing: the bar already moves | No updates for a minute |
| Applying update · Checking code | Applying the update · Checking the code |
| Enter manually | Fill it in yourself |
| Edit | Change · Change your ticket |
| Mark done | Yes, it is done |
| Save for later | Go on later |
| Other | Something else |
| Select all that apply | More than one is fine |
| Select project | Choose |
| 3 more agents | There are 3 more agents at work. |
| All caught up | Nothing needs you |
| No tickets in progress | Nobody is working on a ticket right now. |
| Unanswered · Optional | Left open · You can also leave it to whoever works on it |
| Ready for approval | Everything is checked: is it done? |
| Decline | Not now |
| Reason | Why not? |
| Updated | Last changed at |

**One name for each thing.** Use the first word everywhere, also in the help, and none of those after it. The owner decided these: nobody changes one, or adds a synonym, without asking.

| Name | Not |
|---|---|
| Tunnel; Public address for the address itself | other journals, reached at |
| Built-in | shipped, included, comes with the journal |
| Your machine | your computer, local, native |
| Docker | server, container, runs in the journal |
| Separate copy | worktree, checkout, workspace |
| Subagent, Main agent | child, parent, family, delegation |
| Assignee, Unassigned, Assign | who has it, holder, anyone, give to |
| Needs you; Needs answer for a question | waiting for you, waiting for a user |
| Done, Mark done | completed, finished, ended |
| Report, Reports, for what an agent hands in to another agent | hand-in |
| Version; Release only for a plugin | revision |
| Chat; Session only for one of a driver | conversation, inbox |
| Processes | commands, background command |
| New … on the start button, Create on the last one | make, write |
| Delete when it is gone for good, Remove when it only leaves a list | take out |
| Reply to a comment, Answer to a question | |
| Try again | retry |
| Couldn’t load | not loaded, loading failed |
| Permissions; Network access for addresses | rights, grants, may do |
| Without asking, Needs approval | at once, allow all |
| Manual | by hand |
| Updated | last changed |
| Offline | away |
| Merge, for two tags | combine, take together |
| Transfer | hand over, give away |
| Importance and Expired, of a memory | weight, faded |
| Command, for what a user pastes in a terminal | line, shell line |
| Processor | CPU |
| Deleted, no longer available | gone |
| Provider, for Claude or Codex as a choice | driver, program |
| CLI, for the program on a machine; Journal CLI for ours | program, journal command, terminal |
| Sign-in; Your machine for its own | login, this machine’s sign-in |
| Download files, Upload files | Get files, Send files |
| Denied, of a tool call | Refused |
| Prompt, for a question in the terminal | menu |
| … retention, for a setting that keeps a number of records | … kept, history limit |
| Done, for a process that is no test | Passed |
| Background service | folder service |
| Queued, for an agent without a free slot | Waiting for a free slot |
| Select, on a label, button or error | Choose |
| Variables, in an instruction | fields, placeholders |
| Topics, in the help | subjects |
| Background worker, Long job worker, File edit worker, Signal worker | Background work, Long jobs, File edits, Signal reader |
| Expires, of anything shared | ends |
| Reference, of a secret; Token, of a service’s saved credential | token of a secret; key, secret, authtoken |
| Project copy, as a label | Copy |
| Plugin catalog, Catalog URL | List |
| Blocked by, in a task’s block dialog and page | Waiting for |
| Model complexity range | Model levels |
| Description; Instructions on a profile | Brief |
| Author | Writer |
| Problems, of a script | Check |
| Active, Paused, of an automation or instruction | On, Enabled, Disabled |
| Read-only | Read only |
| Latest version | Newest version |
| Headless | without terminal |
| Use server folder | Connect folder |
| Folders on machines, in the copy settings | Linked folders |
| Local network | My network, Home network |
| Off, Paused, of a tunnel | Turned off |
| Messages as a title; Main agent | Inboxes, parent |

## 14. Fix a finding or change code repeatedly

Fix the cause of every finding on touched files, including old findings. Never weaken a rule, suppress a finding or loosen a time limit to get through. Check the registries before writing a rule or tool.

**Choice for each change.** Use the tool named by a finding. If no rung applies, fix the single occurrence at its source.

1. **Is the code marked `#[Generated]`?** Change its source and rerun the named generator. Never edit generated output by hand. `composer generated` runs them all, and GitHub refuses a commit that leaves one behind.
2. **Does an edit repeat, including a rename or move?** Find the tool in `RefactorToolRegistry`. Extend it or add one if needed. Never repeat the edit by hand or with a script. Preview `php tools/refactor scoped-requests`, for example. Read the diff, then repeat with `--apply`. Stop or list uncertain cases. Never guess.
3. **Does the code need a new architecture check?** Register a `CodeValidator` in `CodeValidatorRegistry` under `tests/Architecture`. In `collect`, read the supplied `ParsedFile` through `NodeIndex`. In `validate`, judge only the collected facts. See `HandWrittenFindByIdValidator` and `tests/Fixtures/HandWrittenFindById/Shelf.php`. Leave PHPStan to type checks. Add a type extension only when documentation cannot express the type and you have measured its cost.

**Do all of these for a rule or tool**

1. Use only the syntax tree and helpers supplied to your rule or tool. Look in `tests/Architecture/Support` for validators and `tools/refactoring/PHP` for refactor steps. Extend a shared helper when needed. Never match code with regexes, load files, parse, reflect or start a process yourself. See `PureValidatorValidator` and `RefactorToolValidator`.
2. For a new tool, extend `RefactorTool` and register it in `RefactorToolRegistry`. Its steps edit only the supplied `CodebaseTree`. The framework writes it once. A generator extends `CodeGenerator` and marks its output `#[Generated]`.
3. Prove each case with `FixtureCase` or `ToolFixtureCase`. Read the expected changes from `record-tool-fixtures` yourself. Keep fixture faults intact. If a move empties a folder, the tool removes it.
4. Inspect the final diff. Rerun the rule and affected checks for every file the change touches. If a finding asks for a shipped migration edit, follow section 8 and correct the rule’s understanding of the new migration.

## 15. Run a command

Run one plain command from the checkout root. Do not pipe, redirect into files, filter the output or add `&`. Use the Journal tools for Journal work. Check Git’s exit status before using its output.

**Choice of how to run it**

1. **Has this development checkout locked the agent out even after the refusal’s remedy failed or proved impossible?** Only the main agent may put `journal panic "<why>"` alone on its shell line with the reason. Use the next ten tool calls only for repair and tell the user. Never bypass rules, messages, questions or a user stop.
2. **Is it a test, check, build, install, server or other long command?** Give `processes_start` its name and command. Continue other work. Use `processes_await` when nothing remains on a started task. Read the result with `processes_read` before reporting. Stop unused servers.
3. **Is it a quick read such as `git status`?** Use the shell directly.

For a new Laravel file, check `php artisan list` and the generator’s `--help`. Use the matching `make:` command with `--no-interaction` when it gives the right shape and location. Use section 14 for repeated edits.

**In an agent’s container.** Run `sh tests/bin/prepare-container.sh` once in your copy, and again after a pause. It installs the libraries and starts a Postgres and a Redis in the project’s Docker. Every command below then runs straight in the container.

PHP runs only in our own server containers. Everywhere else a script is POSIX sh with standard tools and jq. Never use Bash, awk or Python. Use small `verb_noun` functions with local variables. End with `main "$@"`. Share steps in the shell library. Keep scripts out of `compose.yaml` and PHP and JSON in separate files. Encode JSON with an encoder.

A new service stands in `compose.yaml` and in the chart of a cluster, `installer/helm/journal`, like `hooks`. For the cluster, build its image in `installer/lib/cluster.sh` and `installer/lib/build-in-k3s.sh`, give it an address in `templates/services.yaml`, and name every connection it makes in `journal.connections`: what is not named there is closed.

Keep hot reload off while agents work. The owner can apply a commit with Update now. Change image inputs in source and build locally. Check `.dockerignore` and `.gitattributes` for new folders. Never patch a running container.

## 16. Prove the change and finish

**Do all of these**

1. List the behaviours and refusals you will prove before running tests. Give each command, page, tool, state, listener and terminal menu a test class under its owner’s `tests` folder. Name what it tests with `#[TestSubject(ArchiveInboxCommand::class)]`; a script or a migration goes by its path. A subject has one test class for the domains that are on: one alone in its domain, one with each optional domain, and one in `tests`, where every domain is on. A second one, or a feature test without a subject, stops the run before its first test. A test that walks many subjects carries `#[WalkerTest]`. Check the result as well as the change it made.
   Every page has a test that opens it and checks it with `assertInertia`, and every endpoint of a controller has a test that
   calls it: `assertInertia` when it answers with a page, otherwise where it leads or the file it gives. Check a value that
   loads later with `reloadOnly`, never with an Inertia header written by hand.
2. Use PHPUnit with `EngineTestCase`. Read `testing-best-practices` when available. Seed through a command or domain Api. A test may write rows itself only for a state no command can make, such as rows of an older version, or for more rows than a test has time to make. It says which with `#[WritesRecords('…')]`, and writes no more than that state. Assert fields and events, never the words of a sentence. Add frontend tests for behaviour the server cannot show. A change to copy or appearance alone needs no new behaviour test. Commit a Docker mock scenario with each Docker change. Replay sanitised recordings for Docker and drivers.
3. Run only affected tests, as “Which tests to run” below says. In a plan, run them at phase end. `composer test:affected` checks changed files against architecture rules too. `AffectedTestPicker` normally caps selection at 50 PHP test methods and skips `tests/Screens` and `tests/Everything`. Compare the selected tests with your list. Run missed ones with `composer test:run -- <files>`.
4. For a page, layout or anything they read, also run `composer test:pages`. Run it before installation too. For a new kind of route record, add its example to `PageSwitchTest`. `PageSwitchTestCase` compares switches with full visits and checks that reloading no page value runs no page query. Reload each value alone. For terminal menus or their scripts run `composer test:screens`.
5. Fix each cause. For a slow test, find the slow work. For example, replace repeated scans in validators with the shared index. Keep the time limit. Advance the clock or await the actual event. Never wait out real time. Rerun failed tests, including slow ones, by file and method with `--filter=method`. For example, use `composer test:run -- domain/Toolkits/tests/Mcp/BuildToolkitImageToolTest.php --filter=without_toolkits`.
6. Run `vendor/bin/pint --dirty --format agent` on changed PHP before a commit outside a plan or at phase end. `composer test:affected` checks the types. Recheck affected behaviour after fixes.
7. Read the diff and search for remaining callers. Remove dead code, replaced paths and obsolete tests. Keep lines within 120 characters. Follow section 17 for calls, spacing, imports, comments and Laravel conventions.
8. Say what now holds in the commit message. Report the evidence and any gaps. For example, “The Files tab loads edit details only when opened.”

**Testing events**

Every test in which one thing leads to another gives the journal the steps in order and says what holds at the end. Each
step runs for real, with all it sets off, before the next one.

```php
$this->journal->dispatched([new EventX(…), new EventY(…), new EventZ(…)], function (AssertableJournal $journal): void {
    $journal->assertRaised(EventZ::class, times: 1);
});

$this->journal
    ->always(fn (AssertableJournal $journal) => $journal->assertRaised(TaskDeleted::class, times: 0))
    ->dispatched([
        'done' => new UpdateTaskCommand($task->id, $completed),
    ], function (PlanAssertableJournal $journal) use ($plan): void {
        $journal->assertPlanHasStatus($plan->id, PlanStatus::Completed);
    });
```

- A step is a command, an event, or a closure that gets what the steps before it gave, by their names. `ActingAs`,
  `Refused`, `Passes` and `TurnEnds` say who takes it, that it is refused, that time passes and that an agent stops.
- A record of the journal really changes, by its command or its Api. A bare event is for what comes from outside, the
  subjects of an extension and what only listens.
- `always()` holds after every step, and sees only what that step raised.
- What is asserted about a domain stands in its own `…AssertableJournal`, in its tests folder, never in the base class.
  The type of a closure's parameter chooses it. An architecture rule keeps the base free of domains.
- Ask raised events of the journal (`assertRaised`, `times: 0` for none). Never write a helper of your own for it.

**Which tests to run**

| When | Tests | How |
|---|---|---|
| While you work | Only the test files you touched | A run of their own, with `isShort`, so they do not wait behind long ones |
| A change is done, also before installing it in your own journal | The affected ones, with the types and the code rules | `composer test:affected`, once |
| About twenty changes, or before a push | The whole suite of each changed domain, every changed test, and of the rest what reaches the change | `composer test:changed -- --since=<commit>` |
| Publishing something new for everyone | The whole suite | When no other agent tests |
| Before publishing, after the whole suite | Every page, address, action and tool, called in a journal full of records | `composer test:everything -- --processes=4` |

- `composer test:affected` is all a change needs: at most 50 affected tests, then the code rules and PHPStan on the changed
  files and no other file, and the types of the screens when a screen changed. Never run the types or the code rules apart.
- Code rules that compare files need the whole project, so an affected check leaves them out and says how many. They run,
  like PHPStan over everything, only before publishing for everyone. Never build a check that reads more than what changed.
- `composer test:everything` finds every route, `#[PageCommand]` and tool by itself and makes its inputs from their rules,
  so a new one needs nothing there. It fails on an exception, on more than 500 records in one read, on a query without an
  index and on the same query more than ten times. `-- --filter=tasks` takes one route, action or tool. What cannot be
  called by itself stands in `UncallableRegistry` under its reason, and a new growing table without a record fails: make
  one in `tests/Everything/Database`. No other run takes it along.
- Never run the whole suite to feel safe. When a change touches so much that you doubt what it affects, name the affected folders and run those.
- Tests run in one process while other agents work on this machine, as their hooks wait for the same processor. Are you
  the only one who tests? Then `--processes=4` at most.
- A test in the folder of a domain boots only what it needs: the core domains, its own domain with what that one requires,
  and each optional domain named in `#[RequiresOptionalDomain(…)]` on the test, on a trait it uses or on the class it tests.
  Does it need another domain? Then it crosses a border: mark it when that domain is optional for yours, take the record of
  `SeedsBookmarks` where any record will do, or put it in `tests/<Domain>`, where every domain is on.

**Where the running journal gets its code.** A journal in development runs from its own checkout, so changing files in the project changes nothing in it. It takes over what is committed on `version-6` once an update is started, which also builds the page files; Vite’s development server runs only for the files of the project. `sh .docker/dev/run-from.sh checkout` chooses the checkout and `local` the files of the project.

## 17. Code style

`composer lint` runs Pint, and nothing else. The architecture rules find the rest and name the tool that fixes it. What neither can decide:

### A call reads as a sentence of named values

- An argument never works something out: no call inside a call with arguments, no text put together, no ternary, no closure that does a job of its own. Name the value just before the statement, or make it a private method. A call with only plain values may stand as an argument.
- A closure is never kept in a variable and never holds another one. Pass a method: `array_map($this->stepAt(...), $places)`.
- A ternary stands alone: the whole value of an assignment, a return, a match arm or an arrow function.
- A local that only the next return hands on is written in place.
- A condition built from two or more facts of the object itself is a method named for the question. It asks the positive question, and the caller negates it.
- Pass the object, not two or more of its properties.
- A class does not grow a set of small questions about one value. The value becomes an object that answers them.
- A fallback is never made only to be tested away: `getOrThrow(...)` or `?? throw`.
- A status a page shows is one fact its owner records, never worked out from several sources by the page. A status of a live connection is what was seen last, stored with its time, and no longer holds once that is too old. A draft that only this browser holds may be known by the page alone.

### Layout

- The methods of a model stand in sections: Accessors, Constructors, Mutations, Relations, Predicates, Getters, Asserts, Internals, Scopes. Those of a state: Lifecycle, Hooks, Events, Internals. A divider is written `// ----------[ Getters ]----------`.
- Constructor properties are promoted. Every parameter and return has a type, and an array names its shape in the doc comment.
- Enum cases are in TitleCase, such as `Monthly`. A control structure always has braces.
- A blank line stands between statements that do not belong together, and around a block and a return.
- A keyed array with two or more items has one per line. A list stands on one line while it fits in 120 characters.
- A class is imported under its own name. Two of one name are told apart by their namespace: `use App\Drivers\Claude;` and `Claude\TerminalDriver`.
- A method that fills in or replaces one of a parent or an interface carries `#[Override]`.

### Doc comments

- Every class, and every method that is no test, constructor or filled in contract, says in one plain sentence what it does or gives back. A second sentence only for what the first cannot say, such as what an empty result means.
- Never how it does it, who calls it, what it replaced or what it will become. No metaphors: code does not know, ask or hear.
- Say what a reader cannot guess from the name. A constant whose name says it all has no comment.
- A comment with tags names every parameter and the return. Give a column type the generator cannot know with `@column` at `casts()`.

### Laravel and the outside

- Files go through the injected `Filesystem`, never through PHP's own functions. Only a script that runs before Laravel does, such as a health probe, uses those. A JSON file we ship is read straight into a Data and bound once. A folder comes from the config through `#[Config]`.
- Every HTTP request goes through Laravel's client, the Docker API on its socket included. Never write a request as text.
- A container's environment is an `EnvironmentVariableBag`, never an array.
- Octane keeps the app running: no state of a request in a singleton or a static property.

## 18. Keep the journal quick

Forty agents can work at the same moment, and each sends a hook for every tool. What costs little once is done forty times a second. So count the **work**: queries, rows, files read, programs started, requests, containers and bytes. Never count seconds, as a busy machine makes them different every time.

**What a number may do.** The aim is no waste, not the lowest number.

1. What the journal did before costs no more than it did in the version before.
2. Something new may cost what it needs. Its number goes up in the same commit, and the commit says what the new work is.
3. Never cut a corner for a number: no check of access left out, no value shown that may be stale, no error kept quiet, no
   feature made smaller, no query hidden in another place. When the right way costs a query, it costs a query.

**The ladder.** Go down it for everything you add or change that runs at a tool, a message, a page, an event or a clock. At a yes, do what stands there, then go on with the next step.

1. **Does an agent wait for the answer, as at `PreToolUse` and `PostToolUse`?**
   - Never: PHP that answers a tool hook. Forty agents then stand in line for four PHP workers.
   - Do: put the rule on the state with `ToolRuleSource`. PHP writes it on the card of the agent beforehand, and the Rust program in `rust/hooks` answers the tool from that card. PHP handles the hook afterwards, from the queue.
2. **Does it open, list, compare or hash the files of a project?**
   - Never: `find`, `git status`, `git diff` or a checksum over a folder, at a hook, on a clock or for a page. A project has twenty thousand files.
   - Do: take the paths from the tool call itself: the edit the driver reports, or the files the command names. Read those and no others.
3. **Does it take a lock, or make somebody wait?**
   - Never: `lockForUpdate()`, `Cache::lock()`, an advisory lock or `sleep()`; an HTTP request, Git or Docker inside a transaction or a web request.
   - Do: just write. Postgres locks the record during that one write, and the bus does a command again that met another. What waits for something outside, and may wait itself, is a queued job, sent after the commit.
   - A machine or terminal asking for work gets the work already available and an immediate reply. Count the reply in
     terminal request times, including machine reports whose contents stay out of the request log.
4. **Does it have to arrive at once**, such as a message, a turn, the end of a process, or word from one container to another?
   - Never: a Laravel queue. Its worker does one thing at a time and is a whole PHP program that waits.
   - Do: a dispatcher, as “What a dispatcher is” below says. A person's work goes first.
   - A queue is for work that runs long or may wait, such as downloading an archive, an image or a backup.
5. **Does an open page show it?**
   - Never: an event that makes the page fetch a value the server just worked out.
   - Do: send the value itself along: a class that extends `LiveValueShown`, or one row as `StartedAgentRowShown`. The page fetches only when a record was added or removed, or when the value is over `BYTES_LIMIT`.
6. **Does it run every second or every minute?**
   - Never: `usePoll`, `setInterval` or a `#[RunEvery]` that goes over all records to see whether something changed.
   - Do: let the event of the change start it. Can only a clock know, as with something that expires? Begin with one query on an index for the rows that are due, and stop when there are none.
7. **Did one record change, and do you work out a whole list?**
   - Never: reading three hundred agents because one of them took a step.
   - Do: put the id in the event. Read, work out and send that one record.
8. **Does it ask the database?**
   - Never: a query inside a loop, `get()` without a limit, a filter or an order without an index, or whole rows to count them.
   - Do: collect the ids and ask once with `whereIn`, load relations with `with()`, end a list with `limit()`, count with `count()`, and add the index in the same change.
9. **Does another class in the same request, job or batch read this too?**
   - Never: finding the same agent, run or profile twice.
   - Do: hand the record on as an argument. Is it read by every request and changed now and then, such as the members of a chat? Keep it in Laravel's cache with `remember()`, and let the event that changes it make it stale, as `ChatMemberCache` does.
   - Do: mark a readonly service that three classes ask for with `#[Scoped]` (`php tools/refactor shared-services`), and let a program that loops call `SharedServices::forget()` between two pieces of work.
10. **Does it start a program or a container?** Count them. In a script each `grep`, `sed`, `cut`, `jq` and `$(…)` is a program. In PHP each `ShortLivedContainerRunner::run()` is a container, with a disk and a network of its own.
   - Never: a program for each line of a file, a loop with `sleep 1`, or a container for each file you read.
   - Do in a script: `while read`, `case` and `${name#prefix}` of the shell itself, and one `jq` that gives all fields in one go.
   - Do with containers: one container whose script makes the folder, writes the settings, reads the files and prints every answer. What is the same for all agents on one commit is made once and shared.
11. **Does it write, to the database or to the disk?**
    - Never: a row for each event that nobody opens, an update that changes nothing, two transactions for one action, or a copy of files that stay as they are.
    - Do: one transaction for one action, a write only when the value differs, a number in one row in place of a row each time, and one clean copy that is shared, with only the changed files beside it.

**Do all of these**

1. Prove it with a count in a test: `queriesOn()` of `CountsDatabaseQueries` for queries, the requests of an open page for a change, the containers of a job. A number such as `MOST_QUERIES`
   goes up only for new work the commit names, never to let a waste through.
2. Is something slow? Find the work that causes it and take that away. Never answer it with fewer agents, a longer time limit or more waiting.
3. A repair of performance brings its guard in the same change. Can no test hold it? Say so in the commit message.

### What a dispatcher is

A dispatcher sees that something should happen and tells the one that does it. Then it lets go. It is small, and it does
nothing else. `TurnDispatcher` is one.

| A dispatcher | It never |
|---|---|
| looks whether there is something to hand out, with one bounded look for all of it | reads a record for each thing, opens a file, or asks Git, Docker or another server |
| tells the one that does the work | does the work itself, or waits for its end |
| hands out one thing and gives the others their turn | goes through a long list while another waits |
| signals directly | dispatches a job, or puts something on a Laravel queue: the work would stand in a line again |

**Choice: is it a dispatcher?** The first yes counts.

1. **Is it the work itself?** Then it is none. Work that runs long or may wait is a job on a Laravel queue, and a handler or a listener starts that job.
2. **Does it follow a write of your own domain?** Keep it in the handler or a state, as section 5 says.
3. **Must something start the moment it is there, whoever made it?** Write a dispatcher. Its name ends in `Dispatcher`.

**What was taken away, and must never come back**

| It did this | What holds it off |
|---|---|
| Every hook of an agent waited for one lock; requests were cut off and took PHP workers along | `LockFreeValidator` |
| Tools waited for PHP to judge them | `ToolRuleStateValidator`, `rust/hooks/tests/answer.rs` |
| A batch of hooks read the same states, agents and runs over and over | `HandleHookEventsTest`, `MOST_QUERIES` |
| Each step of one agent made an open chat read all its agents again, 19 queries over 300 agents | `LiveValueShownTest`, `ShowStartedAgentWorkTest` |
| A page worked out values nobody asked for, or asked by the clock | `EagerPageValueScan`, `PageSwitchTest`, `PagePollValidator` |
| A list read every record there ever was | the limit of 500 records in `QueryLimit`, `ScopeIndexValidator` |
| Looking whether a container is well started PHP each time | `ServiceHealthTest`, `MOST_LOOKS` |
| Tables that grow by themselves kept every row | `GrowingTableValidator` |
| Each affected check read the tree of every file one by one and made its database anew | the work line of `affected-tests.php` with `CheckWork`, `CodeReadingTest`, `MadeDatabase` |

## 19. An extension

An extension is a Composer package with domains of its own. The guide for its makers is `docs/extension-development`.

**Choice.** The first yes counts.

1. **Is it something every journal needs, or does it change what another domain decides?** It belongs in the journal.
2. **Has it one subject?** An extension of one domain, as `tests/Fixtures/Packages/test-extension`.
3. **Has it subjects with records and pages of their own, explained one at a time?** One domain each, as in `tests/Fixtures/Packages/test-library`. A thing belongs to the domain that must still work without the others.

| Name | Several domains | One domain |
|---|---|---|
| Class that lists the domains | `<Name>\<Name>Extension` in `src/` | none |
| With its maker in front | `<Maker>\<Name>\` in place of `<Name>\`, here and below | none |
| A domain | `<Name>\<Domain>\<Domain>Domain` in `domain/<Domain>/src/` | `Domain\<Name>\<Name>Domain` in `src/` |
| Key, language file | of extension and domain: `test-library-loans`, `test_library_loans.php` | of the domain |
| Tables, indexes, record types, tools | begin with the extension: `test_library` | begin with the domain |
| Routes, icons | begin with the extension: `test-library` | begin with the domain |

**Do all of these**

1. An extension class only names its domains in `title()` and `domains()`, a written-out list. Nothing else stands in `src/`, and each folder under `domain/` is one of them.
2. A domain reaches another, also of the same extension, only through what it offers, and names it under `dependencies()`. No two need each other (sections 2 and 3).
3. What two domains share lives in the lowest one.
4. Tables, record types and icons begin with the name of the extension and keep it, so a table keeps its name when it moves to another domain.
5. One switch, one install, one uninstall: never one for a domain.
6. Write names in full: `Organization`, never `Org`.
7. What it needs of the journal goes by a front door. A missing door is asked for, never worked around.
8. The journal never knows of an extension by name.
9. The namespace of an extension of several domains is its own name, or `<Maker>\<Name>\`. A namespace the journal or a
   library has already is refused. Keys, routes and tables come from the name alone, so two extensions of one name
   never stand in one journal.

`composer extension:check` judges a package by these rules, and the example packages are checked by `tests/Install/ExtensionCheckTest.php`. Move code between domains with `move-classes` and `rename-extension` (section 14).

## 20. A plugin

A plugin brings knowledge of its own: tools, skills, profiles, scans, dashboards. The journal gives it the ways to do so, and knows nothing of what it brings.

**Choice for each thing a plugin needs.** The first yes counts.

1. **Is it knowledge, a word, a list, a rule, a step or a text of the plugin's own subject?** It stands in the plugin: in its manifest, its tools or its files. The journal never holds a copy.
2. **Can the plugin do it with what a manifest offers today?** Use that. Write down in the guide for plugins what was hard to find.
3. **Would a plugin about something else want the same?** Build it in the journal, under a word that fits both, and prove it with a made-up plugin of another subject.
4. **Does only this one plugin want it?** Then it is knowledge of the plugin after all. Go back to 1, and find the smaller, general thing underneath: “its tools may keep a folder for each project”, never “its list of findings”.

**Do all of these**

1. No key, name, program, file, version or word of a plugin stands in the code, the screens, the images or the texts of the journal, also not of one we make ourselves. The manifest names what runs, with which image, command and settings.
2. A new release of a plugin never needs an update of the journal.
3. A plugin registers its own tools. The journal runs them, tells them who calls, for which project and in which copy, and passes on their answer as it stands.
4. What a plugin may do is asked in its manifest and approved by a person. A new ability is a new permission, never a way around one.
5. Another plugin may work in a wholly different way. A shape that fits one alone, such as a screen for its kind of result, is a block the plugin fills in.
6. A test of the journal uses a made-up plugin, never a real one.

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

</laravel-boost-guidelines>


