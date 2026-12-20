# Building a domain on the engine

Every new domain follows the rules below; the Inboxes domain (`domain/Core/Inboxes`) is their worked example in the
code. Read it before writing or changing a domain.

## Words

- Create, update and delete for a record; add and remove for attaching a related record (a pivot row). Never send,
  open, start, make, join, leave, assign, mark or hand over where one of these says it.
- A command has the verb of what really happens, so a domain's own verb is right where it says more than one of these: a
  question is answered (`AnswerQuestion`, `$question->answer(...)`, `QuestionAnswered`), never updated with an answer
  and never given a created answer. The model has the method of that name, and its event says it in the past tense.
  Create, update and delete are for a record with a model of that name, or the one thing the domain is named after
  (`RecordVerbValidator`).
- A command is `<Verb><Model>`, its handler `<Verb><Model>Handler`, its Data `<Verb><Model>Data`, its event
  `<Model><Past tense>`.
- A read is never a command, only an entry of the domain's API; a `Read<Model>` action exists only where opening a
  record changes something (`ReadMessage` records its reader).

- A class is named for what it is in plain programming terms: a registry, a resolver, a collector, a
  bus, a handler, a listener, a layout, a service provider. Never a made-up word, and never a word that hides the kind
  of class (a registry is never a list, a map or a catalogue).

## Models

- A domain has one root (`RootModel`); every other model is a child (`ChildModel`) with `root(): BelongsTo`. A record that
  has a life of its own beside it, such as a card in a chat that other domains add and close by its own id, is a second
  root and never a child reached around its parent. A child is reached only through its root; its static reads throw `ChildModelReadRefused`.
- A model never reads records in a method of its own. It declares which records belong to it as a **relation**, also when
  that is a part of them or takes a value (`messagesBefore(ChronologicalPosition $position, int $limit): HasMany`), and the generator
  writes every read of it with the same values: `get`, `first`, `has`, `count` and the ids
  (`getMessagesBefore($position, $limit)`). A relation always gets its values: one that would take an Option is two relations, such as
  `lastMessages($limit)` and `messagesBefore($position, $limit)`, and the caller chooses (`ModelReadValidator`). Ids of a relation come from its generated ids read (`messagesAwaitingReaderIds(...)`), never from its records
  turned into ids (`RelationIdsValidator`). Whether a relation has a record is asked with its has read,
  `hasPreparingOperation()`, never by finding the record and asking the Option (`RelationHasValidator`,
  `php tools/refactor relation-has-reads --apply`). A model that needs a record to change itself or to check a rule uses those
  reads too. A record of the model itself is found by its scopes where it is needed, never by a static finder
  (`ModelReadValidator`, `php tools/refactor model-reads relation-api --apply`).
- Only a parent creates its children. Each relation to a child gives the parent a generated, protected `create<Child>`; the
  parent offers a public `add<Child>(...)` that asserts its rules and calls it (`$inbox->addMember($actor)`), and nothing
  else calls `Child::create(...)` (`ChildCreationValidator`). `php tools/refactor relation-api --apply` writes each model's
  relation API from its relations (get, has and count reads per relation, scoped relations included, and the protected
  `create<Child>`) and has the model use its `<Model>RelationApi` trait; run it after changing a relation or a child's
  `create`.
- A model makes its own row with a static `create(<models it depends on>, <Verb><Model>Data)` and changes it with
  `updateWith`, `delete`, `add<Related>`, `remove<Related>`. Each asserts its own rules in `assert...` methods, writes only
  its own rows and raises its own event.
- A static constructor (`create`, `create...`) takes the records it depends on (a model, an `Actor`, a
  `RecordReference` to any record, an `Option` of one, or a list the command names) and one Data, last (a Dto when
  its values never leave the server):
  `create(Inbox $inbox, Actor $actor, Option $repliesTo, array $uploads, CreateMessageData $data)`. Never an id, also not
  an `Option` holding an id or an id under another name: a parameter is judged by its name and by what the method does
  with it, written into an id column or compared with an id. Never a loose value such as a number, a text, a switch, an enum or a time: those are
  columns and stand in the Data (`ModelConstructorArgumentValidator`). This holds because a command's Data carries no id
  either: the handler receives the models the bus loaded from the command's ids and hands them to `create`. Only the
  row's own id, which a command gives as a parameter, may stand first. What a constructor needs to know from
  outside, such as whether a login lies in its folder, the handler hands it as a value object (`LoginFilePresence`), and the
  constructor asserts on it; the handler asserts nothing itself (`HandlerAssertValidator`).
- A model reads whatever it can read itself: other rows of its own model, its children and its relations. Its
  constructor and change methods take only what it cannot read: the records the command names or it works on, another
  domain's answers through its API, values from outside the database (a Docker answer, a file) and the Data of the change.
  A handler never looks up a record of its own domain only to hand it in, and a model never takes a list only to check
  a rule against it, which a caller could leave empty: `StorageLock::create` reads the locks held near its folder
  itself (`CheckedRecordsValidator`). A record, an Option or a list a handler reads with a query or a scope of its model
  and hands to that model's method is read in the method: `php tools/refactor handed-reads --apply` moves the read there
  when the method is handed every value it takes.
- The same holds for every method that changes a model (`updateWith`, a verb of its own): it takes the records it works on
  and the change's Data where one exists, never their ids. `Project::switchStorage`
  takes the `ProjectStorage`, not its id (`ModelMutationArgumentValidator`). A loose value belongs in the Data, unless it
  comes from neither the command nor the database, such as a number from the config; then it stands after the Data:
  first the records, then the Data, then the loose values (`LooseValueOrderValidator`, `php tools/refactor
  loose-values-after-data --apply`). A child the command names is marked
  `#[Child(ProjectStorage::class)]`, and the bus finds it under its root, locks it and hands it to the handler, which never
  looks it up itself (`HandlerChildReadValidator`, `php tools/refactor handler-children --apply`). Any other child the handler finds through its root
  (`$project->getStorage($command->storageId)`), and a record of a domain it requires through that domain's API. A value
  from outside the database that is no record, such as a Docker container or the journal's own installation, is a value
  object that says what it is and answers what the model asks of it, never a bare string named like an id.
- A model sets an id column through its generated relation API, never by hand: `set<Link>($record)` fills the column
  without saving, for a `create` that saves once at its end, and `assign<Link>($record)` fills it and saves, for a change
  that only links. An `Option` link takes an `Option` of the record. On itself a model calls only
  `set<Link>`, never `assign<Link>`, and saves once, so no change saves twice behind its back
  (`ModelAssignCallValidator`, `php tools/refactor model-set-calls --apply`). A linked record is read with `get<Link>` or `find<Link>`, never found by its
  id column (`ModelReadValidator`). The generator writes them, with `get<Link>` and
  `find<Link>`, for every belongsTo but a child's root, and `BelongsToOneActor` gives `setActor` and `assignActor`
  (`LinkSetterValidator`, `php tools/refactor link-setters --apply`).
- Only a handler of the model's own domain, or the model itself (a parent making its child), calls a model's `create`
  and change methods. Every other class that needs a model's values, such as a service, a calculator or a formatter,
  takes the model's Resource, so it cannot change the record (`ModelChangeCallerValidator`, `HandedModelValidator`,
  `php tools/refactor resource-parameters api-resources --apply`).
- Every model's Resource is generated whole and marked `#[Generated('resource-shapes')]`: the id and every other id
  first, then its other columns and accessors, then its relations, each marked `#[RelatedResourceOf(Model::class)]`, a
  to-many one a collection of the related Resources and a single one an Option of the related Resource, both empty when
  the relation was not loaded. A count a scope selects is an Option of the count; an Option takes no default, as a value
  not given is None. A property declared by hand is a question of the model, a public method without arguments, filled
  from it (`ResourceShapeValidator`, `php tools/refactor resource-shapes --apply`).
- A handler hands a model the whole record and the whole Data, never a value of one (`$data->mode`), an actor's id or an id
  of the command (`HandedPieceValidator`).
- The Data knows what a value must look like, and the model only takes it. A value is cleaned by a cast on its property
  (`#[Trimmed]`) and checked by validation attributes on it (`#[Max(120)]`). The command bus checks the Data of every
  command before its handler runs, wherever that Data was made, and checks one object once.
- `create` and every change take the values with `$this->fillFromData($data)`: it goes over the properties the Data class
  declares itself, skips what was left out and sets the rest, and the cast of the column makes the enum. Where a value
  depends on the record, the model gives a closure, which gets each given value and the name of its property, and may return
  another value. The call comes before every column the method sets itself, so nothing it set is written over; a default
  comes after it, only when the value was not given.
- A method of a model that takes a Data never changes a value of it by hand (`trim($data->name)`), never asserts one by
  itself (blank, too long) and never asks whether one is `Optional`. The `casts()` of a model for its columns stay: they
  turn the value that is set into the enum or the `Option`. An `assert...` method is only for what depends on the record or
  on others, such as a task that has ended or a name that is taken. `GivenDataValidator` finds each such place, and
  `php tools/refactor given-data --apply` makes one `fillFromData` of plain sets when the method sets the column of every
  value of the Data. A method that takes only some values of its Data sets each one plainly, `$this->folder = $data->folder`,
  so a rename and a type check reach it.
- Every method that creates or changes a model (`create`, `updateWith`, `delete`, a verb of its own) sets its columns
  itself, however long it gets. A private method may set columns only when two such methods share it, and never calls
  `fillFromData` (`PrivateStepValidator`, `php tools/refactor private-steps --apply`). A private method that only calls
  others, works out a value or asserts is fine.
- An event or a command carries a value its model casts to an enum, such as a status, as that enum, never as its
  string; the same holds for a value the code keeps as an object, such as an account provider
  (`EnumValueStringValidator`).
- A model raises only the events about itself: the event named after a model is raised in that model's own create or change, never by its parent; only adding or removing a child is the parent's own event, such as `InboxMemberAdded` (`ForeignEventValidator`). Each change raises an event named for what happened (`ProjectDockerChanged`), which extends the model's `<Model>Updated`; a listener names the exact change, and one that means every change of a model is typed on its group type, as an event reaches only the listeners of its own class and its interfaces. Only `updateWith` raises `<Model>Updated` itself (`ChangeEventValidator`, `php tools/refactor change-events --list=<file> --apply`).
- A create or a change raises exactly one event along any one path: the one that says what happened, which extends the
  model's `<Model>Updated` where it is a change, never that event beside it. A fact more than one listener needs from it
  is a value of that one event, such as the native child a `HookCalled` reports (`SingleEventValidator`).
- A model raises an event with `raise()`, from the interface `EventRaiser` and the trait `RaisesEvents`: the model bases
  have both, and a model that cannot extend them, such as `User`, uses the two itself. The running command sends the event
  after its commit, so a model changes only inside a command: an event raised outside one is refused. Nobody calls the
  global `event()` or the `Event` facade (`GlobalEventValidator`).
- A method that only links a record, saves and raises its event is the model's own `assign<Link>`, never a method under a
  name beside it such as `attachTo`. It calls the one of the trait and raises the event. Whenever a class overrides a
  method of a trait it uses, it takes the trait's version in as `private` under the same name after two underscores
  (`LinkAssignmentValidator`, `php tools/refactor link-assignments --apply`):

```php
use UploadRelationApi {
    assignMessage as private __assignMessage;
}

public function assignMessage(Message $message): void
{
    $this->__assignMessage($message);

    $this->raise(new UploadAttached($this->inbox_id, $this->id, $message->id));
}
```
- An agent and a user are actors: both implement the engine's `Actor` and pass its methods on to their `actor()`. A
  method that takes an actor is handed the agent or the user itself; a table stores its `actorId()` in `actor_id`.
- Every id of an actor says id: `actorId()`, `memberId`, `memberIds`, `readerId`, the column `actor_id`. Never `actorKey` or
  `memberKey`.
- A condition on a model's rows is a scope the model declares; outside the model a query only chains scopes and ends
  in a read or an aggregate. No `where`, `orderBy`, `join`, `with` or raw clause anywhere else; a relation a read needs
  is loaded on the records read (`->get()->load('members')`). A scope or an API read is named for what it selects by,
  `forActor`, `forRecord`, never `ofActor` (`ForScopeNameValidator`, `php tools/refactor rename-member --list=<file>
  --apply`, then `php tools/refactor scope-stubs --apply`).
- A relation calls the scopes of the related model and never chains `where` or another builder condition, so no condition
  is written twice: `hasMany(StorageOperation::class)->forStorage($storageId)->fill()->running()`
  (`RelationConditionValidator`, `php tools/refactor relation-scopes scope-stubs relation-api --apply`, which names a scope
  after the case, `running`, `notEnded`, or the column, `forStorage`, `withDigest`).
- A query that may find no record ends in `->option()` (the engine's `ModelQuery`), never `->first()` wrapped in
  `Option::fromValue` (`FirstWrappedInOptionValidator`, `php tools/refactor query-option-calls --apply`).
- No scope repeats a builder method: use `find`, `findOrFail`, `findMany`, `whereKey`, `latest` or `oldest`
  (`RedundantScopeValidator`, `php tools/refactor redundant-scopes --apply`).
- A check stands once: a scope never writes out the whole condition of another scope of its model, it calls that scope
  (`$query->notEnded()->...`, not `$query->where('is_ended', false)->...`), and two scopes never test exactly the same
  thing. A scope with an `or` condition is left out, as its conditions do not all have to hold
  (`RepeatedConditionValidator`, `php tools/refactor repeated-conditions --apply`; a copy is removed by hand).
- A numbered model declares its column on its class with the engine's `#[SequenceNumber('number')]`, and a new record
  that was not given one takes the next of the model's own sequence (`<table>_number_seq`) when it is saved. A child
  model, such as a revision or a phase (`#[SequenceNumber('position')]`), takes the highest among its root's records plus
  one. A value made from the number, such as a default name, is given in the model's own `creating` step, which runs after the number is filled. `create` never works a
  number out itself from `max() + 1` (`SequenceNumberValidator`, `php tools/refactor
  sequence-numbers --apply`). A numbered model uses `MatchesNumber` for the scopes `withNumber` and `newestNumberFirst`, and
  a root with a number implements `SequentialRecord`, so a tool finds it by `task:12` (`RecordTypeRegistry::referenceOf`).
- The name of a record type, such as `project`, is written once, in its domain's `recordTypes()`. Everyone else names the
  class: `RecordReference::to(Project::class, $id)`, or the subject class the domain offers. A name before a colon, in a
  constant or given to a `new RecordReference` is a fault (`RecordTypeNameValidator`).
- A record that is searched implements `SearchableRecord`: `searchedAttributes()` names every text of it that is worth
  finding, its name first, and a text of the parts inside it as `messages.body`; `searchHit()` says how it shows. Its
  domain gives `new ModelSearch(Task::class)`, and the one search tool then finds it everywhere, by type, by attribute and
  inside one record. Only a domain that searches in another way writes a `SearchProvider` of its own.
- What every model shares comes from the engine, so a model declares only what differs: the `MatchesWords` scope finds
  rows by the column its `WORDS_COLUMN` names, and a status enum that `use StaysEnded` refuses a move once it has ended.
- Every enum uses the engine's trait `ComparesSelf` and is compared only through it: `$status->is(TaskStatus::Open)`,
  `isNot`, `isOneOf(...)` and `isNotOneOf(...)`, never `===`, `!==` or `in_array` over its cases. A value that may be
  missing is an `Option` and selects the case: `$status->select(TaskStatus::Open)->isDefined()` (`EnumComparisonValidator`,
  `php tools/refactor compare-enums --apply`).
- A column cast to a date or time is given the time, never a text made from it (`->toIso8601String()`, `->format(...)`)
  (`TimeTextValidator`, `php tools/refactor time-texts --apply`).
- A column cast to an enum is given the case, never its value or a literal: `'status' => BuildStatus::Queued` in
  `$attributes`, `$this->status = TaskStatus::Open` (`EnumColumnValueValidator`,
  `php tools/refactor enum-column-values --apply`). A call hands a parameter typed as an enum the case too
  (`php tools/refactor enum-arguments --apply`).
- A column with a constant default declares it in the model's `$attributes`, never in a migration alone, and `create`
  never sets a column to a fixed value such as `0`, `''` or `false` (`ModelCreateDefaultValidator`,
  `php tools/refactor model-attribute-defaults --apply`).
- A value not there yet is an `Option`, never null or a blank string: every Option column of a model casts to `ClearableOption::class` (or `ClearableOption::asCast(Data::class)`), an Option of ours that `App\Casts\OptionCast` hands out (`OptionCastNameValidator`, `php tools/refactor option-cast-names --apply`), and
  the model's Resource keeps the same `Option` property through the same cast.
- No parameter, property or result of our own may be null: it is an `Option`, and one that overrides a vendor's method
  keeps the signature it is given. A property worked out once has no default and is filled with `??=`. A prop of a page
  that may be missing is `LiveProp|Option` with its resolver giving the `Option`, a setting that may be missing comes in
  through `#[ConfigOption('<key>')]`, and what a vendor gives goes into `Option::fromValue()` where it comes in
  (`NullableTypeValidator`, `php tools/refactor null-options --apply`, which lists what it leaves for a hand fix).
- No type is a value or `None` (`Reply|None`), nor `None|Some`: it is an `Option`, so its reader has to unpack it. What stands in
  for a missing value is the caller's choice, at the place it unpacks: `$agent->ask(...)->getOrElse($firstWords)`, never a
  fallback argument of the method (`OptionUnionValidator`).
- A yes or no is never an `Option`, as that gives three answers: it is the plain bool. A fact that has to be asked for is a
  method that throws when it was not, and a third answer is an enum (`BooleanOptionValidator`).
- A value there only sometimes is made with one maker, never a ternary between `new Some(...)` and `new None()`:
  `Option::fromValue($value)` when the value itself may be null, a blank text or an empty list, which it all gives as
  empty (0 and false are values), `Option::when($condition, $value)` when something else
  decides, with a function for a value that may only be read while the condition holds (`OptionTernaryValidator`,
  `php tools/refactor option-ternaries --apply`).
- No blank string literal stands in the code of the app, the domains or the tools, only in tests, fixtures, language
  files and config: a text that may be missing is an `Option<string>` defaulting to `new None()`, asked with
  `isEmpty()` or `isDefined()`, never compared with a blank string (`BlankStringValidator`, `php tools/refactor
  blank-strings --apply`, which lists what it leaves for a hand fix).
  The contents of a file and the source of a script may be empty on purpose: they are given by name, `contents: ''` and
  `source: ''`, and a file is emptied with `JournalFilesystem::putEmpty()`.
- A model column and a value class are given the plain value, and is emptied with `clear()` on the Option it gives (`$this->folder->clear()`), never set to null; only a model names ClearableOption (`ClearableOptionValidator`); a model's `$attributes` never holds null: an empty Option column's default is `Option::NONE`, which the model base turns into an empty column (`NullAttributeValidator`, `php tools/refactor none-attributes --apply`); three or more columns are cleared in one `$this->clearAll(...)` of the trait `ClearsOptions`, which every model base uses (`ClearRunValidator`, `php tools/refactor clear-all --apply`) (`NullColumnValidator`, `php tools/refactor option-clears --apply`); the cast makes the `Option`: never
  `new Some(...)`, `None::create()` or `Option::fromValue(...)` written to a column or handed to `::from()`
  (`WrappedOptionValueValidator`, `php tools/refactor option-values --apply`). An `Option` property of a value class
  takes no cast attribute, as laravel-data casts and sends out every `Option` through `OptionCast`
  (`OptionCastAttributeValidator`, `php tools/refactor option-cast-attributes --apply`).
- An `Option` parameter that every call fills with `new Some(...)` is the plain value; calls in the tests
  count, so a test that passes `None` keeps it an `Option`. `FilledOptionValidator` lists each, and
  `php tools/refactor filled-options --apply` makes it plain at its declaration, its calls and its reads.
- An argument that may be left out of a domain API, or of the `new(...)` of a command's Data, is the one place that
  takes null: it is typed
  `string|Option|null $origin = null` and takes the plain value, null or an Option. The method makes the Option where it
  uses it, `Option::ensure($origin)`; a value for a Data it hands on as it is, as the Data makes the Option. No call of an API wraps a value in `new Some(...)`; what an API gives back stays an
  Option (`NullableTypeValidator`).
- `Option` parameters stand after every other parameter and default to `new None()`, so a caller with nothing to give
  leaves them out; a Data a method takes last keeps its place after them (`OptionParameterValidator`,
  `php tools/refactor option-defaults --apply`, which leaves a method a subclass may override for a hand fix). A call
  never passes a last `new None()` its parameter already defaults to (`NoneArgumentValidator`,
  `php tools/refactor none-arguments --apply`).
- A model makes its Resource with `asResource()`, which is `XResource::from($this)`; every Resource extends Spatie's
  `Resource` and maps its input from snake case.
- A root's `delete()` removes its children in the same transaction, through cascading foreign keys.
- A pushed migration is never edited, renamed, split or deleted; see "A pushed migration is never touched again".

## Commands and handlers

- Nobody passes a command the actor it runs as. A command whose handler uses that actor implements
  `AuthenticatedCommand` and uses the trait `HasAuthenticatedActor`; the bus fills it with the signed-in actor and binds
  it to the handler's `$actor` (`AuthenticatedActorValidator`, `php tools/refactor authenticated-actors --apply`). A
  command whose handler does not use the actor is a plain command, and keeps no property its handler does not use
  (`UnusedCommandPropertyValidator`, `php tools/refactor unused-command-properties --apply`).
- Who acts lives in Laravel's context (`CurrentActor`), so a queued job or listener acts as whoever queued it. Work that
  another actor does, such as an agent answering a user, runs in `CurrentActor::actingAs($actorId, $work)`. An event
  reaches a state as the actor whose stack it is on.
- A command about an actor, such as whose presence or state stack changes, names that actor as a target.
- Every id is a parameter of the command, never a property of its Data: the Data holds only the record's own values
  (`CommandDataIdsValidator`). An id that may be missing is an `Option<string>` parameter, and a
  reader action fills it from the request value of the same name. The id of a second record a page action is about,
  such as one folder of a project, is a plain parameter that the action fills from the value named after it (`storage`
  for `storageId`), as a tool does.
- A handler reads an id the command carries from the command, never from the record the bus bound for it
  (`$actor->actorId()` where the command has the actor's id): `CommandIdReadValidator`, fixed by
  `php tools/refactor command-id-reads --apply`.
- A handler is marked `#[Handles(...)]`; the bus binds the targets (loaded and locked), the actor, the Data and the
  command into `handle()`. A target may be an `Option` of an id: `#[Target(Comment::class)] public Option
  $repliesToCommentId` hands the handler `Option $repliesToComment`, the record when the id is given and found, `None`
  when it is not, so no handler reads an optional id and looks it up itself. Each binding attribute is handed its property by the reflector (`PropertyAttribute`) and
  reads, resolves and names it itself; code never reaches back to the property beside its attribute (`PropertyAttributeValidator`). One attribute is read with `findAttribute(X::class)`, an Option, never
  `attributes(X)->first()` (`php tools/refactor find-attribute --apply`). A handler only calls models, checks nothing itself, and uses only idempotent classes. It calls no `assert...` method of a model: the model asserts its own rules inside the constructor or change it offers (`HandlerAssertValidator`).
- The bus locks every root a command names in one order, by class and id, so two commands never wait for each other. A
  command that changes a root it has no target for, such as an inbox its text names, gives those ids in
  `furtherRootIds()`.
- A handler gives back the record it created or changed (the model, or the resource another command answered), never
  its id; the caller reads the id (`HandlerReturnsRecordValidator`).
- A command says what dispatching it gives back with `@extends Command<T>` (or its base, `@extends TaskCommand<T>`):
  what the bus hands back for its handler's result, a model as its resource, an Option or a list item by item, a
  Generator's returned value, and `null` for none. `dispatch()` takes `Command<TReturn>` and returns `TReturn`, so every
  caller gets the type without a cast, and an abstract command base passes it on with `@template TReturn`
  (`CommandReturnValidator`, `php tools/refactor command-returns --apply`).
- When `handle()` takes the command it handles, the command is its first parameter (`HandlerCommandFirstValidator`, `php tools/refactor handler-command-first --apply`).
- There are as few commands as possible, as the model does nearly everything itself. A command is right when a person, an
  agent or an event from outside causes exactly that. A step of something larger that has a command, a note of how far a
  job came and an ordinary update under a name of its own are no commands of their own.
- A model does the whole change itself, its related records included: a handler never splits it into small commands of
  its own domain, also not in an `#[Atomic]` command (`DomainCommandYieldValidator`). Cancelling a link is the model's own method,
  never a `CancelProjectLink` command a handler yields.
- A command never dispatches another. A handler may yield commands, events or jobs: they are sent after the commit,
  never awaited. Each command is one transaction. Follow-up work in another domain is a listener that dispatches that
  domain's own command.
- A domain never writes another domain's records as a consequence of its own. What follows from something that happened
  is a listener on the event of the domain that owns it: Questions answers a question and raises `QuestionAnswered`, and
  Chat listens to it and writes the answer in the chat, wherever the question was answered. A handler calls another
  domain's writes only when its command is `#[Atomic]` and makes one thing of records of several domains, as below; the
  command bus refuses it in any other command (`ForeignWriteValidator`).
- Work that makes one thing out of several records at once, such as creating a chat (an actor, an agent, an inbox), is one
  command marked `#[Atomic]`: `$inbox = $this->inboxes->create(...)`. Every command dispatched while its handler runs, also
  inside another domain's API, runs at once in the same transaction and gives back its result; one failure undoes all, and
  the events and jobs go out once, after the whole commit. A command without the attribute dispatches no other.
- In every domain, when several kinds of record go through the same job (docking a card in a chat is one example), there is one command for that
  job, and it takes an interface that every kind implements: `DockRecordCommand` takes a `Dockable`. Never a command,
  handler, listener or Data per kind of record. The domain that owns the job owns the interface and ships one
  implementation for every plain record (`ImmediateDockable`) and one for each kind that differs (`DockableProcess`,
  which waits before it shows). Another domain only names its record to the owning domain's API
  (`ChatApi::dock($inboxId, RecordReference::to(Task::class, $id))`); it needs no class, command, listener or provider of its own.
  Before you write a second command, listener or class that does the same job for another kind of record, change the
  first one to take the interface instead. What differs between the kinds, such as how long a command waits before it
  shows as a card, is a method of the interface, never a command of its own (`RecordCommandCopyValidator`).
- A listener may queue a job itself, through Laravel's job dispatcher; a command a listener dispatches only to queue
  jobs goes (`QueueOnlyCommandValidator`). A command a page or a tool dispatches is its way in, and may only queue one.
- A read of another domain that must find its record calls the API's `OrFail` sibling, `$this->agents->forActorOrFail($actor)`,
  never an Option read refused only as missing (`ApiOrFailValidator`, `php tools/refactor api-or-fails --apply`).
- Commands that are always sent together are one named command. Signs of it: the same commands sent by one method in
  two or more places, a command that takes the result of the one sent just before it, or two commands about the same
  record sent one after the other. Commands sent apart on purpose carry `#[SeparateCommands('<reason>')]` on their method (`JoinedCommandValidator`).
- A listener, a job, a controller or an API method may dispatch several commands, each its own transaction. Changes
  that must always happen together are one action with a name of its own: one command named for it, such as
  `HandOverNote` where the note leaves one owner and goes to another, whose model does the whole change in one
  transaction (`#[Atomic]` when it spans domains). Never several commands dispatched one after the other for it. A
  command whose handler only sends other commands is a relay: its caller sends them itself (`RelayCommandValidator`).
- No permissions: every signed-in actor may view every record and run every command. Signing in stays required for
  every page, route and tool. Nothing checks which signed-in actor may view or change a record, and nothing hides a
  record from a viewer: authorization will be designed later, in one place, for the whole journal. Until then a model
  asserts only its own rules, such as a status that ended, and a read returns none only for a record that is gone.

## Agents and accounts

- Every agent is created on an account: `CreateAgentCommand` takes the account as a required, loaded target. An agent from a
  terminal on a user's machine runs on that user's local account for its driver, an account that holds no login,
  made the first time it is needed.

## The domain class and the API

- Each domain has one `<Name>Domain` class implementing `App\Engine\Domains\Contracts\Domain`, which only registers the
  domain: the domains it stands on (`dependencies()`, a `DependencyDeclaration` object with the `required` and the `optional` ones), its API when it has one (`api()`), its commands (`commands()`; the bus finds each one's handler beside
  it, `CommandHandlerPairValidator`), MCP tools, listeners, migrations, the routes of its controllers, record types, search
  provider, settings, states, its pages and the screens it adds to another page (`screens()`, through `ScreenProvider`) and its `navigation()` (a `Navigation` of
  `NavigationItem`s and `NavigationGroup`s).
  Nothing is discovered.
- A domain has an API only when another one asks something of it: exactly one, which its domain class names in `api()`
  (`DomainApiValidator`). A domain nobody asks anything of has neither. An API is for access from outside the domain only: another domain, or core, reads and writes the
  domain through it and nothing else. What it exposes and how it is built stands in "A domain's API exposes only what
  others need".
- A domain that is not rebuilt to that shape yet has only its class, `TasksApi`. Its reads return the Resources of the
  domain's own models or an `Option` of one, never a model and never null (`ApiModelReturnValidator`, `php tools/refactor
  api-resources --apply`); its writes dispatch the domain's own commands and give back their result.
- The domain is the only place that queries its own models: code outside it (core, another domain, a
  page or listener of another domain) never calls a static read, a scope or a query on them, and reads and writes the
  domain only through its API.
- Every API implements `DomainApi`, which is a `ResourceStore` like the engine's own stores. Every method of one either
  reads the domain's own models through a query, reads the states on an actor's stack or dispatches one of its own commands; a method that does none of these (a helper, a text, a constant, a pass-through)
  is a fault, and every mutation goes through a command.
- Nothing inside a domain uses its own API: the domain's pages, resolvers, listeners, states, tools and handlers read
  its models through their scopes and dispatch its commands themselves.
- An API never reaches outside its domain: it uses only its own models, commands, Data, Resources and the engine,
  and never passes a question or a write on to another domain (an `InboxesApi::isAgent` asking `AgentsApi` is wrong; the
  caller asks `AgentsApi`). What combines several domains, such as a page's data, lives in the caller, which asks each
  other domain's API itself. An API holds only what other domains really need, never a god class of the domain.
  One code validator flags all three faults: an API reaching outside its domain, a domain using its own API, and
  code outside a domain querying its models.
- An API never returns a query of any kind, a builder, a relation or a `ListQuery` (`StoreQueryValidator`): every read returns the records themselves. A domain's own list page builds its `ListQuery` from its own
  models (`new ListQuery(Task::query()->newestNumberFirst())`); a page listing another domain's records gets one
  finished page of their Resources, or of their list items, from that domain's API, `paginate(...)` returning a
  `LengthAwarePaginator`, and hands it to the layout as `new FinishedPage($paginator)`. Both are a `ListSource`.
- The enabled domains are listed by class in `config/journal.php`, outside the app; the app never names a domain
  (`CoreNamesDomainValidator`). A listed domain whose required domain is not enabled is left out, and so is every domain
  that requires it in turn.
- Outside an `#[Atomic]` command a handler never calls another domain's writes: work in another domain starts from a
  listener of an event, a page, a tool or a controller.

## What a domain adds to others

- Everything a domain adds to a page, a menu or a chat follows one pattern: a class says one thing, and the
  domain class names it in its one list, `extensions()` (`ExtensionProvider`), whatever its interface is, such as
  `ReaderExtension`, `ContextMenu` or `InstructionFilter`. Whoever reads them asks
  `DomainRegistry::extensionsOf(ReaderExtension::class)`, or `extensionClassesOf()` when it needs no object of each; no
  interface of a domain gives a list of its own for one kind. Never a verb phrase (`PublishesFiles`), and never a domain class
  that reads records itself. These interfaces live with whoever reads them: in core when core itself does, in the domain
  that reads them otherwise, which the filling domain then names in `dependencies()` (see "Core or domain").
- A domain fills in the contract of a domain it names as optional with a class of its own, marked
  `#[RequiresOptionalDomain(...)]`, and lists that class in `extensions()` of its domain class (`ExtensionProvider`): one
  list for every contract, as the domain class itself never fills in the contract of a domain that may be off. The owner
  reads them with `DomainRegistry::extensionsOf(ToolMark::class)` and works without any, as Chat shows a tool that has
  no `ToolMark` as a plain request named after the tool.
- A domain never listens to its own events: what follows inside a domain is done or sent by the handler of the command, or by a state (`DomainEventListenerValidator`). `listeners()` is for the events of others alone. What follows in an optional domain, such as docking a new record in the chat, is a job marked `#[RequiresOptionalDomain(...)]` that the handler yields: it calls that domain's API after the commit, and is left out while that domain is off. A job implements the bus's `Job`, and runs at once after the commit in the order it was yielded, or on the queue when it is also `ShouldQueue`.
- What follows in one domain from an event of another is an ordinary listener in `listeners()` that dispatches a command.
  Never a listener of a special kind, and never a contract of the engine that stands in for the other domain's command.
- A contract takes one base type, never a list of its kinds: `AgentNotice`, not `InboxMessageNotice|FinishedWaitNotice`.
- The script language belongs to Scripts, and every word of it is a class in `extensions()`: a `ScriptTrigger`, a
  `ScriptCommand`, a `ScriptEnum`. A domain that knows of Scripts, such as Tasks, gives the words about itself; Scripts gives
  those about the domains it is built on and about Chat, Profiles and Notifications, which do not know it. A word says its
  key and the domain it is about, and its full name follows from that: `Journal.<Domain>.<Events or Commands>.<key>`. What a
  script sends out goes through the API of that domain, from a job of Scripts. A trigger may name a command of a domain
  Scripts requires as what it waits for.
- One record has one card: the same `RecordCard` shows in a chat and beside it. No place makes a card class of its own.
- The chat an agent works in comes from its run. The newest chat of an actor is never taken for it.
- A domain that only has something extra for another one names it as `optional` in its `dependencies()`, and each class that needs it is
  marked `#[RequiresOptionalDomain(...)]`. The class stands in the ordinary list of its kind, and the engine leaves it out
  while that domain is off: a listener, a tool, a page with its tab, a controller with its route and a state on a stack.
  Nobody asks in code whether a domain is on. A class marked for an optional domain may use that domain's API, as it only
  runs while the domain is on; an unmarked class never uses an optional domain at all. A list of classes that domains give
  is read through `DomainRegistry::classesOf()`, which leaves those classes out.

- A domain gives its records a card for the chat and its dock with two pieces, and Chat never names it: a `RecordCard` of
  Chat (the record's class, the class of the card's data, whether a user can dock it from its menu, and
  `#[ReloadSignal(...)]` with the event groups that change it), listed in `extensions()`; and a job that the handler of the
  record's command yields, which docks a new record in the chat its agent works in with the trait `DocksNewRecord`.
  Both are marked `#[RequiresOptionalDomain(ChatDomain::class)]`. `tests/Fixtures/DockCards` is the
  worked example.

## Terminal screens

- A domain gives a terminal screen as a `TerminalMenu` built from the menu library's parts, its texts in its language file
  and its choices naming what they run: its key hints are actions, such as `MenuAction::goBack()`, and an action of its
  own is made in that screen; the shell only draws it. See "Terminal menus are made by the backend".

## Pages, tools and tests

- A page is a small class extending a layout (mostly the list layout), reading its own domain's models through their
  scopes and another domain through that domain's API; it changes things only by dispatching commands. Each record a page addresses has its own form request on `RecordRequest`
  (see "Pages are configured by the backend").
- MCP tools are named `<subject>_<verb>`, each running one command, which the tool names in `$command`. `CommandTool` fills
  it from the arguments: `taskId` from `task`, `memberIds` from `members`, an `Option` from one that may be left out, and
  a Data with `::from($request)`. A tool writes a `commandFor()` of its own only when it has to look something up first
  (`ToolCommandValidator`, `php tools/refactor tool-commands --apply`). The actions of a page are filled by the same
  `CommandBuilder`, each caller with its own `CommandInput`.
- Commands, pages and MCP tools are always tested, one test file each, in `domain/<Name>/tests/Commands`, `tests/Pages`
  (asserted with Inertia's `assertInertia`) and `tests/Mcp`; what else gets a test, and how, is in "What a test is and how
  it asserts".
- The engine's own tests live in `tests/Engine`. Each domain has a suite of its own.

## Running tests

- The default way to test a change is Affected Tests, `composer test:affected`: it runs the tests the changed files can
  break, and nothing more. Run a test by name only to rerun a failure, or while another agent's unfinished work lies in
  the same checkout, when Affected Tests would reach it.
- Each domain has a test suite of its own in phpunit.xml, named after it (`Scripts`, `Agents`), and runs only when it
  is named: `php artisan test --testsuite=Scripts`. A new domain gets its suite with `php tools/refactor
  domain-test-suites --apply` (`DomainTestSuiteValidator`).
- While working on a domain, run only the suites of what changed: `sh tools/changed-suite-tests.sh` runs each changed
  domain's suite and those of the domains that name it in their dependencies, required or optional, one level deep,
  Engine when the engine or the shared test support changed and App for the rest of the app.
- Before a commit, run Affected Tests, `composer test:affected`: `Tests\Support\AffectedTests\AffectedTestPicker` walks
  out from the changed files ring by ring (the classes they declare, then the files naming them, also through the
  interfaces, handlers, listeners, bindings, route names and tables they serve), at most three rings and 200 test
  methods, nearest first. It never runs the whole suite: a changed composer.lock or composer.json reaches the code
  using the packages that changed, and a changed config file reaches the code that reads a key whose value changed. The whole run is
  only for when the owner asks for it.

## Old code

- Code waiting for its replacement carries `@deprecated`; new code never uses it, and `DeprecatedUseValidator` fails on a
  domain that does. See "Old code is marked and replaced whole".
