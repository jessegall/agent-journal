# Domain development

The one guideline about domains. The Inboxes domain (`domain/Core/Inboxes`) is the worked example in the code: read it before
you write or change a domain. Most rules here have an architecture rule that finds the fault, says what to do and names the
tool that fixes it.

## Core or domain

- Core (`app`) is what the journal cannot run without: the bus, actors, sessions and starts, records, the engine, settings,
  pages. It never names a domain, not in a class, a folder, a comment, a text or an example. It may say memory, rule, actor,
  agent, instruction, message, script, document, terminal, project and skill.
- A domain is a part the journal can run without: switched off, core and every domain that does not require it still work.
  It owns its subject whole in one folder: models, migrations, commands, events, pages, tools, texts, frontend and tests.
- The domains everything else is built from are core domains, in `domain/Core`: Agents and Inboxes. They always run, and
  require only each other. Every other domain lives in `domain/<Name>`.
- A contract belongs to whoever reads it, never to who fills it in. Core reads it and works with no domain present: core. One
  domain reads it: that domain's `Contracts`. Several read it: the domain they are all built on.
- `config/journal.php` lists the domains that are on, by class.

## Which domain may use which

- A domain names each domain it uses itself in `dependencies()`: `required` when it cannot do its work without it, `optional`
  when only an extra uses it. A core domain is always required. The dependencies form no cycle, optional ones included.
- A class that needs an optional domain is marked `#[RequiresOptionalDomain(...)]` and stands in the ordinary list of its kind.
  The engine leaves it out while that domain is off. Nobody asks in code whether a domain is on.
- Of another domain you use only what it offers: its API, its events to listen to, its contracts to fill in, the values its API
  takes and gives, the layout a child page extends, and a dialog a page opens or adds a step to. Its commands, models, helpers and exceptions are its own.
- You receive the objects of another domain and never make one. Exceptions: the values a contract of that domain asks you to
  give back, the Data of a command a state yields, and the shape of another domain's component that a resolver fills.
- A record holds the id only of a record of its own domain, core or a domain its domain requires. The domain that owns the
  subject keeps the link: projects know their agents, an agent knows no project. When the id stands on the wrong side, turn the
  link around, or let the other domain fill in a contract.
- A service of another module is injected as an interface from that module's `Contracts`. A value needs no interface.

## The domain class

- `<Name>Domain` only registers. Its `#[Registers]` lists every class by kind: `models` by the name of their record type,
  `commands`, `tools`, `states`, `pages` and `extensions`. The journal's own classes stand in the same shape in
  `App\CoreClasses`. Nothing is discovered.
- Everything a domain adds to a page, a menu, a chat or a script is a class that says one thing, listed in `extensions`,
  whatever its interface is.
- Whoever needs such classes asks the injected `Journal`:
  `$journal->extensions()->implementing(ReaderExtension::class)->make()`, or `names()`, `keyedBy()`, `groupedBy()` when no object is
  needed. Without any, the reader uses a default, never an error.
- A fact about a class that is fixed when it is written is an attribute on it: its key, its icon, its position, the model it is
  about, the minutes it runs (`#[RunEvery(1)]`), or a mark such as `#[InternalCommand]`. An interface holds only what needs the
  object or an argument.
- The name of a record type is written once, in `models`. Everyone else names the class: `RecordReference::to(Project::class, $id)`.

## The API: the one way in from outside

A domain has an API only when another one asks something of it. It is the few things another domain has to ask, never a
list of what the domain can do. Check these questions for each method and stop at the first yes.

1. Does no other domain call it? It goes, or is never written. Seeding a test is no reason.
2. Does it do work that belongs to the domain, such as preparing a folder or keeping something tidy? The domain does it itself,
   when the thing it belongs to happens.
3. Can the caller listen to an event, or use a link it holds? The method goes.
4. Is it a find with one more condition? It becomes a filter of that find.
5. Is it a step of something larger? The larger thing is the one method.
6. Does it serve one caller in one case only? The caller makes it from the finds and their filters.
7. Otherwise it stays, named for what the caller wants.

```php
$inbox = $inboxes->findOrFail($id, InboxFilters::all()->withMembers());
$messages = $inboxes->findMessages(MessageFilters::inInbox($id)->last(20));
$answer = $inboxes->send($id, $body, $messageId, files: $file);
```

- Outsiders inject the contract `Contracts\InboxesApi`, which binds the class of the same name with `#[Bind(...)]`. It extends
  `ResourceApi` when others look its records up (`find`, `findOrFail`, `exists`, `findMany`, `paginate`), else `DomainApi`.
- Each method reads with filters or dispatches one command of its own domain. It never asks a third domain, and never gives back
  a query, a relation or a model.
- What comes back is a small interface per record that extends `ApiRecord`, such as `MessageContract`, filled in by the model's
  Resource. A fact that is always there is a property. One that has to be asked for with a filter is a method that throws
  `RelationNotSelected` when it was not.
- Filters are one immutable chain per kind of record, on `ResourceFilters`. Each step calls a scope and is named for what is
  asked; one that loads something is named `with...`. A read without a bound is refused.
- It takes plain values: texts, numbers, enums and ids. An argument that may be left out is typed `string|Option|null $origin = null`.
- The domain itself never uses its own API: its pages, tools, states and handlers read its models and dispatch its commands.

## Models

- A domain has one root (`RootModel`); the others are its children (`ChildModel`), reached only through it. A record with a life of its own
  beside it, such as a card in a chat, is a second root.
- A model makes its own row with a static `create(...)` and changes it with `updateWith`, `delete` and verbs of its own. Each
  checks the rules in `assert...` methods, writes only its own rows and raises one event.
- The whole change is one method of the model, its children included. Only a parent creates its children, through `add<Child>(...)`.
- Only a handler of its own domain, or the model itself, calls these methods. Every other class gets the Resource.
- They take the records first, then one Data, then a value that comes from neither the command nor the database. Never an id,
  never a loose column value, never a piece of the Data.
- A model reads what it can read itself: its rows, its children, its relations. Nobody reads a record only to hand it in.
- `$this->fillFromData($data)` sets the given values of the Data. The columns the method sets itself come after it. Nothing
  sets a value the column's default already has: defaults stand in `$attributes`.
- Reads go through relations and scopes. A relation says which records belong to the model and calls the scopes of the related
  model; the generated relation API gives its `get`, `first`, `has`, `count` and ids. A condition is written once, as a scope.
  Outside the model a query only chains scopes and ends in a read.
- A link is set with the generated `set<Link>($record)` and read with `get<Link>` or `find<Link>`, never through the id column.
- A value that may be missing is an `Option`: its column casts to `ClearableOption` and is emptied with `clear()`. A column is never
  set to null, and takes the plain value, the enum case or the time itself.
- A numbered model says so with `#[SequenceNumber('number')]`. People see and search the number, tools take the id.
- A record worth finding is marked `#[Searchable(['title', 'brief'])]` and implements `SearchableRecord`.
- A text with versions uses `KeepsRevisions`.
- Generated code is made again after a change: `php tools/refactor relation-api resource-shapes scope-stubs data-builder --apply` and
  `composer models:docs`.

## Commands and handlers

- Use create, update and delete for a record, add and remove for attaching one, and the domain's own verb where it says more:
  a question is answered. The command is `AnswerQuestion`, the method `answer()`, the event `QuestionAnswered`.
- A command is right when a person, an agent or an event from outside causes exactly that. A step of something larger is none.
  A read is none, unless reading changes something. Every command has a way in: a route, a tool, a listener or a state.
- Every id is a parameter of the command, marked with its target: `#[Target(Task::class)]`, `#[Child(...)]`. The bus finds, locks and
  hands over the records. The Data holds the values only.
- The Data cleans and checks its own values with casts and validation attributes. One the API fills extends `CommandData` and
  has a `new(...)`.
- A handler calls the model and gives back the record. It checks nothing, looks nothing up that the bus can bind, and calls no
  `assert...`. A class it uses gives the same answer for the same input, or acts on the outside (HTTP, a file, Docker) and
  gives back what that answered. It gets values and Resources, never a model.
- A command that needs who acts implements `AuthenticatedCommand`. Work for another actor runs in `CurrentActor::actingAs(...)`.
- One command is one transaction. A handler yields what follows (a job, an event); it is sent after the commit.
- Work that makes one thing of records of several domains, such as a chat with its agent, is one command marked `#[Atomic]`:
  only its handler calls other domains' writes, and one failure undoes all.
- Changes that always happen together are one command with a name of its own, never two dispatched after each other.
- The same job for several kinds of record is one command that takes an interface each kind fills in (`DockRecordCommand` takes a
  `Dockable`), never a command per kind.
- A command says what it gives back: `@extends Command<T>`.

## Events

- A create or a change raises exactly one event, named for what happened, with the model's `raise()`. It extends the model's
  `<Model>Updated` where it is a change.
- Every event of a subject implements that subject's one group type, such as `TaskEvent`. A listener that means them all
  names the group, never a list.
- A domain raises only its own events and never listens to them: what follows inside it is done by the handler or a state.
- What follows in another domain is a listener there, which dispatches that domain's own command.
- A value the model casts is carried as that value, such as the enum, never as its text.

## Who may do what

- Signed-in work is open. Where a decision differs by actor, the entry declares a Laravel policy:
  `#[Policy(Notification::class, Authorize::Read)]` on a page, a controller, a dialog or a tool. The policy stands in the domain's
  `Policies` and compares stored facts with `$actor->actorId()`.
- Nothing else asks a policy. A refusal looks like a record that does not exist.
- A private list selects the viewer's rows before it counts, searches or pages.

## Tools, pages and cards

- A tool is named `<subject>_<verb>`, names its command in `$command`, and `CommandTool` fills that from the arguments: `taskId` from
  `task`. It writes a `commandFor()` only when it has to look something up first.
- A page reads its own models through their scopes and other domains through their API, and changes things only by commands.
- A record has one card, a `RecordCard`, for the chat and beside it. A new record is docked by a job its handler yields, with
  `DocksNewRecord`. Both are marked `#[RequiresOptionalDomain(ChatDomain::class)]`; `tests/Fixtures/DockCards` shows them.
- A word of the script language is a class with its name in an attribute. A domain that knows Scripts gives the words about
  itself; Scripts gives those of the domains it is built on.
- Every agent is created on an account. An agent from a terminal on someone's machine runs on that machine's local account.
