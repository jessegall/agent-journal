# Building a domain on the engine

Every new domain is built by the Domain blueprint (journal doc 281); the Inboxes domain (journal doc 282) is its worked
example. Read both whole before writing or changing a domain. These are its rules in short.

## Words

- Create, update and delete for a record; add and remove for attaching a related record (a pivot row). Never send,
  open, start, make, join, leave, assign, mark or hand over.
- A command is `<Verb><Model>`, its handler `<Verb><Model>Handler`, its Data `<Verb><Model>Data`, its event
  `<Model><Past tense>`.
- A read is never a command, only an entry of the domain's store; a `Read<Model>` action exists only where opening a
  record changes something (`ReadMessage` records its reader).

- A class is named for what it is in plain programming terms (owner 69314): a registry, a resolver, a collector, a
  bus, a handler, a listener, a layout, a service provider. Never a made-up word, and never a word that hides the kind
  of class (a registry is never a list, a map or a catalogue).

## Models

- A domain has one root (`RootModel`); every other model is a child (`ChildModel`) with `root(): BelongsTo`. A child is
  reached only through its root; its static reads throw `ChildModelReadRefused`.
- A child is created only through its parent's generated `create<Child>` (`$inbox->createMessage(...)`), never with
  `Child::create(...)` elsewhere (`ChildCreationValidator`). `php tools/refactor relation-api --apply` writes each model's
  relation API from its relations (get, has and count reads per relation, scoped relations included, and the public
  `create<Child>`), has the model use its `<Model>RelationApi` trait, and rewrites stray child creations; run it after
  changing a relation or a child's `create`.
- A model makes its own row with a static `create(<models it depends on>, <Verb><Model>Data)` and changes it with
  `update`, `delete`, `add<Related>`, `remove<Related>`. Each asserts its own rules in `assert...` methods, writes only
  its own rows and raises its own event.
- An actor is passed as the engine's `Actor`; a table stores its `getKey()` in `actor_id`.
- Only the `Actor` contract's method is called `getKey()`, as Laravel names a model's key; everything else says id:
  `actorId`, `memberId`, `memberIds`, `readerId`, the column `actor_id`. Never `actorKey` or `memberKey` (owner 69358).
- A condition on a model's rows is a scope the model declares; outside the model a query only chains scopes and ends
  in a read or an aggregate. No `where`, `orderBy`, `join`, `with` or raw clause anywhere else; a relation a read needs
  is loaded on the records read (`->get()->load('members')`).
- A query that may find no record ends in `->option()` (the engine's `ModelQuery`), never `->first()` wrapped in
  `Option::fromValue` (`FirstWrappedInOptionValidator`, `php tools/refactor query-option-calls --apply`).
- No scope repeats a builder method: use `find`, `findOrFail`, `findMany`, `whereKey`, `latest` or `oldest`
  (`RedundantScopeValidator`, `php tools/refactor redundant-scopes --apply`).
- A numbered model takes its number in `create` from the engine's `NumberAllocator::of(self::class)->next()`, which
  reads the model's own sequence (`<table>_number_seq`); no numbering trait.
- What every model shares comes from the engine, so a model declares only what differs: `RequiredText::assertFits()`
  refuses an empty or too long text with the model's own refusal, the `MatchesWords` scope finds rows by the column its
  `WORDS_COLUMN` names, and a status enum that `use StaysEnded` refuses a move once it has ended.
- A column with a constant default declares it in the model's `$attributes`, never in a migration alone.
- A value not there yet is an `Option`, never null or a blank string: the column casts with `App\Casts\OptionCast`, and
  the model's Resource keeps the same `Option` property through the same cast.
- An `Option` parameter that every call fills with `new Some(...)` is the plain value (owner 72118); calls in the tests
  count, so a test that passes `None` keeps it an `Option`. `FilledOptionValidator` lists each, and
  `php tools/refactor filled-options --apply` makes it plain at its declaration, its calls and its reads.
- A model makes its Resource with `asResource()`, which is `XResource::from($this)`; every Resource extends Spatie's
  `Resource` and maps its input from snake case.
- A root's `delete()` removes its children in the same transaction, through cascading foreign keys.

## Commands and handlers

- A command whose handler uses the actor implements `AuthenticatedCommand` and holds
  `#[AuthenticatedActor] public string $authenticatedActorId` (owner 72162, 72182, 72216); a command whose handler does not use it
  carries none, and keeps no other property its handler does not use; the acting actor travels only that way, never read from CurrentActor in a handler (`AuthenticatedActorValidator`) (`UnusedCommandPropertyValidator`,
  `php tools/refactor unused-command-properties --apply`). Its root targets
  `#[Target(Model::class)] public string $<model>Id`, its children `#[Child(Model::class)]`, actor targets
  `public string $<role>Id`, and at most one Data of plain values checked by attributes.
- Every id is a parameter of the command, never a property of its Data: the Data holds only the record's own values
  (owner 72033, `CommandDataIdsValidator`). An id that may be missing is an `Option<string>` parameter, and a
  reader action fills it from the request value of the same name.
- A handler reads an id the command carries from the command, never from the record the bus bound for it
  (`$actor->getKey()` where the command has the actor's id): `CommandIdReadValidator`, fixed by
  `php tools/refactor command-id-reads --apply`.
- A handler is marked `#[Handles(...)]`; the bus binds the targets (loaded and locked), the actor, the Data and the
  command into `handle()`. Each binding attribute is handed its property by the reflector (`PropertyAttribute`) and
  reads, resolves and names it itself; code never reaches back to the property beside its attribute (owner 71960,
  `PropertyAttributeValidator`). One attribute is read with `findAttribute(X::class)`, an Option, never
  `attributes(X)->first()` (owner 72082, `php tools/refactor find-attribute --apply`). A handler only calls models, checks nothing itself, and uses only idempotent classes.
- A handler gives back the record it created or changed (the model, or the resource an atomic batch answers), never
  its id; the caller reads the id (owner 72054, `HandlerReturnsRecordValidator`).
- When `handle()` takes the command it handles, the command is its first parameter (owner 72048,
  `HandlerCommandFirstValidator`, `php tools/refactor handler-command-first --apply`).
- A command never dispatches another. A handler may yield commands, events or jobs: they are sent after the commit,
  never awaited. Each command is one transaction. Follow-up work in another domain is a listener that dispatches that
  domain's own command.
- Work that needs several commands at once, such as creating a chat (an actor, an agent, an inbox), is one command
  whose handler yields an atomic batch: `$inbox = yield $this->atomic(self::stepsOf(...));`. The steps are a
  private generator method that yields the commands; each runs at once in the same transaction and its answer is sent
  back to the steps, and the handler gets the last command's answer (owner 71999, 72008, 72021).
- Two writes (a dispatched command or a store's write) are never called from one method outside a command handler:
  a store, a listener, a controller or a job dispatches one command (`WritesOutsideHandlersValidator`).
- No permissions: every signed-in actor may run every command.

## Agents and accounts

- Every agent is created on an account: `CreateAgent` takes the account as a required, loaded target. An agent from a
  terminal on a user's machine runs on that user's local account for its program, an account that holds no login,
  made the first time it is needed.

## The domain class and the store

- Each domain has one `<Name>Domain` class implementing `App\Engine\Domains\Contracts\Domain`, which only registers the
  domain: the domains it `requires()`, its commands (`commands()`; the bus finds each one's handler beside it, `CommandHandlerPairValidator`), MCP tools, listeners, migrations, routes, record types, search
  provider, settings, states and its `navigation()` (a `Navigation` of `NavigationItem`s and `NavigationGroup`s).
  Nothing is discovered.
- Each domain has one `<Name>Store` (`TasksStore`), for access from outside the domain only (owner 72244, 72247):
  another domain, or core, reads and writes the domain through it and nothing else. Its reads return the domain's own
  models or an `Option`, never null; its writes dispatch the domain's own commands and give back their result.
- The domain is the only place that queries its own models (owner 72251): code outside it (core, another domain, a
  page or listener of another domain) never calls a static read, a scope or a query on them, and reads and writes the
  domain only through its store.
- Every store implements `ResourceStore`, and every method of a store either reads the domain's own models through a
  query or dispatches one of its own commands; a method that does neither (a helper, a text, a constant, a pass-through)
  is a fault, and every mutation goes through a command (owner 72315, 72318).
- Nothing inside a domain uses its own store: the domain's pages, resolvers, listeners, states, tools and handlers read
  its models through their scopes and dispatch its commands themselves.
- A store never reaches outside its domain: it uses only its own models, commands, Data, Resources and the engine,
  and never passes a question or a write on to another domain (`ChatStore::isAgent` asking `AgentsStore` is wrong; the
  caller asks `AgentsStore`). What combines several domains, such as a page's data, lives in the caller, which asks each
  other domain's store itself. A store holds only what other domains really need, never a god class of the domain.
  One code validator flags all three faults: a store reaching outside its domain, a domain using its own store, and
  code outside a domain querying its models (task 5550).
- A store never returns a query of any kind, a builder, a relation or a `ListQuery` (`StoreQueryValidator`, owner
  72334): every read returns the records themselves. A domain's own list page builds its `ListQuery` from its own
  models (`new ListQuery(Task::query()->newestNumberFirst())`); a page listing another domain's records gets one
  finished page from that domain's store, `paginator(...)` returning a `LengthAwarePaginator`, and hands it to the
  layout as `new ListQuery($paginator)` (owner 72341, 72346).
- The enabled domains are listed by class in `config/journal.php`, outside the app; the app never names a domain
  (`CoreNamesDomainValidator`). A listed domain whose required domain is not enabled is left out, and so is every domain
  that requires it in turn.
- A handler never calls another domain's writes: work in another domain starts from a listener of an event, a page, a
  tool or a controller.

## Pages, tools and tests

- A page is a small class extending a layout (mostly the list layout), reading its own domain's models through their
  scopes and another domain through that domain's store; it changes things only by dispatching commands. Each record a page addresses has its own form request on `RecordRequest`
  (see "Pages are configured by the backend").
- MCP tools are named `<subject>_<verb>`, each running one command.
- Commands, pages and MCP tools are always tested, and nothing else of a domain: one test file each, in
  `domain/<Name>/tests/Commands`, `tests/Pages` (asserted with Inertia's `assertInertia`) and `tests/Mcp`. A test class
  names its subject with the engine's `#[Tests(<Class>::class)]` and seeds through the engine's test helper; an
  architecture rule fails on an untested command, page or tool.
- Everything a rebuilt domain uses is new: the engine, its own classes and the engine's test tools (owner 69305,
  69312). The engine's own tests live in `engine-tests`, each marked `#[EngineTest(<EngineClass>::class)]`; `composer
  test` runs only the engine suite and the rebuilt domains' tests, and the old suites run only when named.

## Running tests

- While working on a domain, run only that domain's tests: `journal engine-tests --filter` on its test folder, or
  `php artisan test domain/<Name>/tests`. Run the engine's suite too only when you changed the engine (owner 69354).

## Old code

- Every old class carries `@deprecated`; new code never uses it, and `DeprecatedUseValidator` fails on a rebuilt
  domain that does.
- A part is rebuilt by deleting its old code first, then writing the new domain from scratch. The rebuild list says
  which part is being rebuilt now.
