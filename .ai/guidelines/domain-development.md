# Building a domain on the engine

Every new domain is built by the Domain blueprint (journal doc 281); the Inboxes domain (journal doc 282) is its worked
example. Read both whole before writing or changing a domain. These are its rules in short.

## Words

- Create, update and delete for a record; add and remove for attaching a related record (a pivot row). Never send,
  open, start, make, join, leave, assign, mark or hand over.
- A command is `<Verb><Model>`, its handler `<Verb><Model>Handler`, its Data `<Verb><Model>Data`, its event
  `<Model><Past tense>`.
- A read is never a command, only an entry of the domain class; a `Read<Model>` action exists only where opening a
  record changes something (`ReadMessage` records its reader).

- A class is named for what it is in plain programming terms (owner 69314): a registry, a resolver, a collector, a
  bus, a handler, a listener, a layout, a service provider. Never a made-up word, and never a word that hides the kind
  of class (a registry is never a list, a map or a catalogue).

## Models

- A domain has one root (`RootModel`); every other model is a child (`ChildModel`) with `root(): BelongsTo`. A child is
  reached only through its root; its static reads throw `ChildModelReadRefused`.
- A model makes its own row with a static `create(<models it depends on>, <Verb><Model>Data)` and changes it with
  `update`, `delete`, `add<Related>`, `remove<Related>`. Each asserts its own rules in `assert...` methods, writes only
  its own rows and raises its own event.
- An actor is passed as the engine's `Actor`; a table stores its `getKey()` in `actor_id`.
- Only the `Actor` contract's method is called `getKey()`, as Laravel names a model's key; everything else says id:
  `actorId`, `memberId`, `memberIds`, `readerId`, the column `actor_id`. Never `actorKey` or `memberKey` (owner 69358).
- A condition on a model's rows is a scope the model declares; outside the model a query only chains scopes and ends
  in a read or an aggregate. No `where`, `orderBy`, `join` or raw clause anywhere else.
- A numbered model takes its number from its own allocator in `create`; no numbering trait.
- A root's `delete()` removes its children in the same transaction, through cascading foreign keys.

## Commands and handlers

- A command holds `#[AuthenticatedActor] public string $actorId` (always explicit), its root targets
  `#[Target(Model::class)] public string $<model>Id`, its children `#[Child(Model::class)]`, actor targets
  `public string $<role>Id`, and at most one Data of plain values checked by attributes.
- A handler is marked `#[Handles(...)]`; the bus binds the targets (loaded and locked), the actor, the Data and the
  command into `handle()`. A handler only calls models, checks nothing itself, and uses only idempotent classes.
- A command never runs another as a step. A handler may yield commands, events or jobs: they are sent after the
  commit, never awaited. Each command is one transaction. Follow-up work in another domain is a listener that
  dispatches that domain's own command.
- No permissions: every signed-in actor may run every command.

## The domain class

- Each domain has one `<Name>Domain` class implementing `App\Engine\Domains\Contracts\Domain`: the only part another
  domain, a page, a listener or a tool touches.
- It lists by hand its commands, MCP tools, listeners and migrations: nothing is discovered.
- Its reads return models or an `Option`, never null; its writes dispatch commands and give back their result.
- A handler never calls another domain's writes: work in another domain starts from a listener of an event, a page, a
  tool or a controller.

## Pages, tools and tests

- A page is a small class extending a layout (mostly the list layout), reading through the domain class; it changes
  things only through the domain class's writes.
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
