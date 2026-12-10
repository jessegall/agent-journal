# Reading records: resolvers and narrowings

A record is a row of the database, held as a model. This guideline says how a class reads records; doc 279 is the
design it follows. Read doc 279 whole before you write or change a resolver, a resolver property, a model relation or
a model scope.

## Why records are read through resolvers

A resolver is the one way a class reads a record from the database. A class asks for one in its constructor and says
in the method that reads which records it wants.

- **You see which records a class reads where it reads them.** `handle()` narrows the resolver with values of its
  command, in the order it reads, instead of attributes above the class, on a base class or on an interface.
- **One meaning, one place.** A narrowing is a relation, a time or a scope of the model, generated from the model, so
  the resolver only repeats what the model says.
- **A resolver is not a query builder.** It holds nothing written by hand and hands out no query: only records.
- **Locks are taken the same way everywhere.** `#[Lock]` locks the record and everything read through its
  relationships. No class writes a lock clause of its own.
- **A missing record is refused the same way.** A record that should be there and is not is refused by its resolver.

## The words used here

- **Resolver**: a class that reads the records of one model, such as `AgentSessionResolver` for `AgentSession`. Each
  lives in a `Resolvers` folder, and all of it is generated.
- **Narrowing**: a method of a resolver that keeps only some records and returns the resolver, such as
  `byId($command->sessionId)`.
- **Root and child**: a root is a model with an id and a life of its own. A child is a model that only exists as part
  of a root. See "Which models have a resolver".

## Asking for a record

A resolver property declares only its shape, its lock and its loads:

```php
#[Lock, Load('agent')]
private AgentSessionResolver $session,
```

- **The shape**: one record by default; `#[Optional]` for one that may be missing (`resolve()` gives an option),
  `#[Many]` for every matching record and `#[Paged]` for one page of them.
- **`#[Lock]`** locks the records for the change. Use it whenever the class changes what it reads.
- **`#[Load('agent', 'sessionToken')]`** reads those relationships with the record, under the same lock.
- There is no `#[Scoped]` and no `#[Bind]`.

Then the method that reads calls only these on the property:

- narrowings, with values of what the method is handed: `$this->session->byId($command->sessionId)`;
- `resolve()`, which reads the record, the option, the collection or the page;
- `exists()`, which asks whether such a record exists without reading it.

```php
$session = $this->session->byId($command->sessionId)->resolve();
$requests = $this->requests->ofProject($projectId)->createdAfter($since)->newestFirst()->resolve();
```

## Narrowings

`ModelResolver` answers every narrowing from the resolver's model at run time. `php tools/refactor resolver-methods
--apply` writes each resolver's `modelClass()`, its typed `one`, `option` and `collection`, and an `@method` line for
`byId`, `byIds`, `locked`, `ignoringMissing` and every narrowing, typed with the resolver's own class so the editor
keeps its template. Run it after adding or changing a model scope or relation; nothing else is in a resolver, and no
trait.

- `byId($id)` and `byIds($ids)` on every resolver: the record the command names.
- Relations to another root model: `of<Relation>($id)` for a belongsTo, the model holding the key
  (`$this->sessions->ofAgent($agentId)`), and `for<Model>($id)` for any other relation
  (`$this->inbox->forUser($userId)`). Never `with...`, which reads as eager loading.
- Time: `createdBefore`, `createdAfter`, `updatedSince`, `newestFirst`, `oldestFirst`.
- A model scope marked `#[ResolverNarrowing]`, under its own name: `$this->links->between($first, $second)`. Mark a
  scope only when callers read records by it directly and no relation or record can say it.

Anything else is read through a record: a named relation on the parent (`User::activeInboxes()`, read with
`#[Load('activeInboxes')]`), or a question the resolved record answers. A model declares every relation it obviously
has, and its inverse: `php tools/refactor inverse-relations --apply` writes the inverses.

## Which models have a resolver

- Only a root model has a resolver. A root model is marked by hand with the interface
  `App\Models\Support\Contracts\RootModel`. A model is a root when all three are true:
  1. It is addressed by itself: commands, routes, events and other records point at it by its own id, without naming
     anything above it.
  2. It has a life of its own: its own states and facts, and commands aimed at it.
  3. It is where the lock is taken: changing it, or anything under it, locks this one row.
- An agent, a session, an inbox, a task and a project are roots. A session belongs to an agent and is still a root:
  belonging to something does not make a model a child, having no life of its own does.
- Every other model is a child and has no resolver: a session's turn and its waiting switch, an agent's restart, an
  inbox's members, a message. A command may carry a child's id, such as `restartId`, but never alone: it carries the
  id of the child's root beside it (`agentId` with `restartId`, `inboxId` with `messageId`), reads the root by it, and
  reads the child through it: `$session->switch`, `$session->liveTurn`,
  `$agent->restarts()->findOrFail($command->restartId)`, `$inbox->getMessage($command->messageId)`.
  `CommandRelatedIdsTest` fails on a child's id without its root's.
- No narrowing takes a child's id: a root model's `#[Scope]` never takes one as its value. `ScopeRootIdsTest` fails
  on one.
- A domain's records that belong to a core root hang on a root of that domain over the same table, because core may
  not name a domain. `Domain\Chat\Models\Chat` extends `Inbox` and is the same record: it holds the chat's marks and
  dock entries as relationships (`$chat->markOf($source)`, `$chat->dockEntryOf($source)`). Such a model uses the trait
  `App\Models\Support\Concerns\IsReadOnly`, which refuses a save or a delete, so the record changes only through
  the model that owns the table.
- Why a child has no resolver:
  - A child is never looked for on its own. Whoever needs it already holds its root, so a second way to read it
    only adds a second place to get the bounds wrong.
  - The root is where the lock is taken. A child read through its root is locked with it; a child read by its own
    resolver can be changed by two actions that each locked something else.
  - The root's relationships say what belongs to it, in one place. A resolver for each child spreads that over many
    classes, and each class has to repeat which root the child must belong to.
  - It keeps handlers short: one resolver in the constructor, and everything else is `$root->something`.
- A model has no static method that reads. What a model answers from its own row and its loaded relationships is a
  method of the model, and it gives an option, never null: `$inbox->activeMemberOf($actor)`.
- Each root model has exactly one resolver: its model resolver, `<Model>Resolver`, with its generated narrowings.
  Which model is a root is a judgment: is the record worth reading on its own? `AgentSession` stays a root although
  it belongs to an agent.
- `tests/Architecture/ModelReadTest.php` fails on a resolver for a model that is not marked a root, on a second
  resolver for one model and on a static read on a model.
  `make:resolver` refuses a child.
- A class that needs a child injects the root's resolver and nothing for the child. Name the relationships it needs
  in `#[Load(...)]`, so they come in the same read and under the same lock.
- On a relationship, call only `find`, `findOrFail` and the like, by id. Never build a `where` chain on one. When a
  child is one row under a condition, give the parent a relationship with a name of its own, such as `liveTurn` for
  the turn that is running.
- Pass the parent around, never a related record beside it: `$session->agent`, not a second variable `$agent`.
- A call on a row that may be missing is written `$session->switch?->delete()`. A value that may be missing and is
  handed on is `Option::fromValue(...)`.
- An id that is only a column of a record the class holds may be read by a static read of that id:
  `AgentSessionResolver::one($restart->session_id)->resolve()`, and `AgentResolver::one($id)->locked()->resolve()`
  to lock it. The static reads a class may make are `one`, `option`, `collection` and `paginator`.
- Never write a new resolver for a child. When you find one, move its reads to the parent's relationships and delete
  it with its last user.


## Locks

- A resolver marked `#[Lock]` locks every record it reads, for update. `#[Lock(ReadLock::KeyShare)]` lets others read
  and makes a delete wait. `#[Lock(ReadLock::SkipLocked)]` passes over records another change holds, for a worker that
  claims due records.
- A record remembers the lock it was read under. Whatever is read through its relationships takes that lock too, so a
  handler never writes a lock for a child.
- No code outside `app/Models/Support` writes a lock clause. `tests/Architecture/RawLockTest.php` fails on one.

## Commands that act on a record

- Every domain has a base command that all its commands extend, named in the singular: `ProjectCommand`,
  `SessionCommand`, `TaskCommand`.
- A command that acts on one record carries its id, such as `taskId`, and its handler reads it:
  `$this->task->byId($command->taskId)->resolve()`. `handle` takes only its command.
- A command that works inside a project implements `ProjectTarget` with an `owner()` that says which project; its
  handler narrows by it: `$this->folder->inProject($command->owner())`.
- A command's policy decides on the record the command names by id: `<model>Id` on the command, or the property
  `#[Authorize(..., record: 'runId')]` names, found through a model scope when the id is not the record's own
  (`through: 'hasRun'`). It is checked before `handle` runs.
- `tests/Architecture/CommandGroupTest.php` fails on a command that does not extend its domain's base, and on one
  that carries a `projectId` without `ProjectTarget`.

## Pages, states and other resolvers

- A state's method that receives an event narrows its resolvers with the event's values:
  `$admission->byId($event->sessionProjectId)->resolve()`.
- A resolver built by its own maker keeps the value its maker builds as a constructor property and narrows with it
  in `resolveValue()`: `ResolverFactory::build(self::class, $context, ['page' => $selection])` and
  `$this->session->ofAgent($this->page->agentId)`.

## No repository and no reading helper

- A class that only reads records for others has no place: no repository, no catalogue, no eligibility class, no
  reader service. Each read goes to one of these, in this order:
  1. A record that belongs to one the class holds: a relation on the model (`$phase->tasks`).
  2. A question a record can answer from its own row and loaded relations: a method on the model.
  3. Records narrowed by values of what the method is handed: a resolver property.
  4. Records read by an id the class holds: a static read, `XResolver::one($id)`, `option`, `collection`, with
     `->locked()` to lock.
  5. A change: the command that already makes it.
- Behaviour that several models or commands share is a trait or a base class method, never a class of its own that reads
  or changes records; a class a handler uses only works from what it is handed (see "What a command handler may use").

## A class handed its values

A class that gets its values as method arguments reads by these, in order, and never through a resolver of its own
built from those values:

1. A relationship of a record it holds.
2. A method of a model that answers from its own row and loaded relationships.
3. A static read by id: `XResolver::one($id)`, `option`, `collection`, and `->locked()` to lock.
4. Otherwise the read moves up into the handler, page, state or tool that has the values, as a resolver property.

A class a command handler uses reads no records at all: the handler reads them and hands them over.

A page data resolver under an Http folder may select what its page needs.

## How such a class is laid out

`composer lint` writes this layout, and `composer lint:check` fails on a class that is not written so.

- Attributes such as `#[Atomic]` stand above the class under `// ----------[ Attributes ]----------`. The class's
  comment comes last, straight above the class; a comment with `@extends`, `@implements` or `@template` stands first,
  above the dividers, where PHPStan reads it.
- In the constructor the resolvers come first, under `// ----------[ Resolvers ]----------`, with a blank line
  between them. Everything else follows under `// ----------[ Dependencies ]----------`.
- A resolver's attributes stand on one line in this order: `#[Optional, Lock, Load('sessions')]`.
- A resolver property is named after its record: `$session`, `$agent`, `$inbox`, in the plural for a collection or a
  page.
- The constructor's comment gives each resolver its type, in the order of the properties:
  `AgentResolver<Agent>` for one record, `AgentResolver<Option<Agent>>` for an optional one,
  `AgentResolver<Collection<int, Agent>>` for a collection and `AgentResolver<LengthAwarePaginator<int, Agent>>` for
  a page.

## What the rule refuses

The resolver rule fails on:

- a `#[Scoped]` or `#[Bind]` anywhere;
- anything in a resolver file the generator does not write;
- a call on a resolver property other than a generated narrowing, `resolve()` and `exists()`;
- a narrowing named `with...`;
- `#[ResolverNarrowing]` on a method that is not a model scope;
- a resolver read with `resolve()->getOrThrow(...)`: ask for one record, which refuses a missing one itself.
