# Reading records: resolvers and scopes

A record is a row of the database, held as a model. This guideline says how a class reads records. It holds only what
is built.

## Why records are read through resolvers

A resolver is the one way a class reads a record from the database. A class says what it needs in its constructor,
with a few attributes, and the journal reads it for that class.

- **A read cannot leave its bounds by mistake.** The scopes a class declares limit every read it makes: to the
  signed-in actor, to the project the command works in, to one session. Code that reads never repeats those
  conditions, so it cannot forget one and show a record of another project or another actor.
- **You see what a class reads by looking at its constructor.** One line says which record, by which id, whether it
  may be missing, whether it is locked and what is loaded with it. There is no query to find further down in the code.
- **Locks are taken the same way everywhere.** `#[Lock]` locks the record and everything read through its
  relationships. No class writes a lock clause of its own, so two changes of one record cannot miss each other.
- **One meaning has one query.** A scope applies the model's own named condition, the same one every other read uses.
  What "active" or "of this project" means is written once, on the model.
- **A missing record is refused the same way.** A record that should be there and is not is refused by its resolver,
  so no class invents its own check.
- **Handlers stay short.** Reading is declared, not written, so a handler holds only what its action does.

## The words used here

- **Resolver**: a class that reads the records of one model, such as `AgentSessionResolver` for `AgentSession`. Each
  lives in a `Resolvers` folder.
- **Scope**: a condition that limits which records a resolver reads, such as "of this session".
- **What the method is handed**: the command a handler's `handle` receives, or the event a state's method receives.
  Attributes read ids and values from it.
- **Root and child**: a root is a model with an id and a life of its own. A child is a model that only exists as part
  of a root. See "Which models have a resolver".

## Asking for a record

A class asks for a resolver as a constructor parameter and says with attributes how it reads. The model handler in
the composing-commands guideline shows all of it in one class.

```php
#[Bind, Lock, Load('agent')]
private AgentSessionResolver $session,
```

- **`#[Bind]`** reads the record by an id of what the method is handed. Alone, it takes the property's name with `Id`:
  `$session` reads `sessionId`. `#[Bind('restartId')]` names another value, and `#[Bind('request.sessionId')]` a
  value inside one. The name must match exactly, or the class is refused when the journal starts.
- **`#[Bind, Many]`** reads every record whose id is in a list: `$inboxes` reads `inboxIds`. A class-level
  `#[Scoped]` that only keeps records by an id or a list of ids is written as `#[Bind]` on the property;
  `composer lint` moves it there, and `ResolverConstructorTest` fails on the scoped form.
- **Without `#[Bind]`** a resolver is bound to no id. It reads through the scopes of its class.
- **`#[Optional]`** says there may be no such record: `resolve()` then gives an option. It is the short form of
  `#[Resolve(Resolve::OPTIONAL)]`.
- **`#[Many]`** reads every matching record, and **`#[Paged]`** one page of them: the short forms of
  `#[Resolve(Resolve::COLLECTION)]` and `#[Resolve(Resolve::PAGINATOR)]`, which `composer lint` writes for you. With
  none of these the property is one record, and a missing one is refused.
- **`#[Lock]`** locks the records for the change. Use it whenever the class changes what it reads. A resolver without
  it locks nothing.
- **`#[Load('agent', 'sessionToken')]`** reads those relationships together with the record, under the same lock. A
  name the model does not have is refused when the journal starts.

Then the class calls only three things on the property:

- `resolve()` reads the record, the option, the collection or the page.
- `exists()` asks the database whether such a record exists, without reading it. Ask it instead of resolving and
  counting.
- A narrowing: one the resolver declares (`$this->member->active()->exists()`), or one
  `php tools/refactor resolver-scopes` writes for each model scope, which takes the scope's values
  (`$this->links->between($first, $second)->resolve()`). A narrowing may take values, and always returns the resolver,
  never a query: a class never touches a query itself.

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
  id of the child's root beside it (`agentId` with `restartId`, `inboxId` with `messageId`), binds the root, and reads
  the child through it: `$session->switch`, `$session->liveTurn`,
  `$agent->restarts()->findOrFail($command->restartId)`, `$inbox->getMessage($command->messageId)`.
  `CommandRelatedIdsTest` fails on a child's id without its root's.
- No scope reads a child's id: a scope class never takes one from what the method is handed, and a root model's
  `#[Scope]` never takes one as its value. `ScopeRootIdsTest` fails on one.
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
- Each root model has exactly one resolver: its model resolver, `<Model>Resolver`, with its scopes and narrowings.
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

## Scopes

A scope limits the records a resolver reads. A class names its scopes above the class, per model:

```php
#[Scoped(InboxMember::class, [new ActorScope('actor'), new InboxScope()])]
```

### Scopes by name

Every `#[Scope]` method of a model is a constant of its resolver, written by
`php tools/refactor resolver-scopes --apply` into the resolver's
`<X>ResolverScopes` trait. Run it after adding or changing a model scope; never write the trait by hand.

```php
#[Many, Scoped(AgentSessionResolver::OF_AGENTS, 'agentIds')]
private AgentSessionResolver $sessions,
```

- Each value of a scope reads the property of its own name from what the method is handed: `ofAgents($ids)` reads
  `ids`. The strings right after the constant name other properties, in the order the constant's doc comment lists
  its values. A `Bind` reads from another entry, and `new FixedValue('x')` passes a string as it is. A property the
  input lacks is refused when the commands compile. Values are never given by name.
- A narrowing no model scope says alone may be a static method of the class itself, given as `self::ofChatAgents(...)`:
  it is handed what the class is handed and returns `fn (JournalBuilder $query) => $query->ofAgents($command->agentIds)`,
  calling only the model's scopes, never `where`.
- A value that is an empty option skips the scope.
- Every journal model also has `WITH_ID`, and, when it has the columns, `CREATED_BEFORE`, `CREATED_AFTER`,
  `OLDEST_FIRST`, `NEWEST_FIRST` and `UPDATED_SINCE`. A model that declares a scope of the same name keeps its own.

### What a scope above the class is for

A scope above the class narrows every read of the whole class, the way a tenant scope does, so `handle()` never
deals with it. Check these questions in order and stop at the first yes.

1. **Does the command name the record by its id?** Put `#[Bind]` on the resolver property. Never a class scope, and
   `WITH_ID` only where no bind can say it.
2. **Does every handler of a group work inside the same record?** Put the scope on the group's base class or
   interface: every chat handler reads the chat of its command's inbox.
3. **Does the class work only on records of a kind that any model may have?** Use the shared scope class:
   `#[Scoped(new Authenticated)]` for the signed-in actor's records, `#[Scoped(new Prunable)]` for records due for
   pruning. A model that is pruned implements `Prunable`.
4. **Otherwise** the condition is part of the action: write it on the property, or in the handler's own steps.

A class scope never picks out the record the command is about, and never stands in for a permission.

- The first argument says what is limited: one model, a list of models, or an interface, which stands for every model
  that implements it. `#[Scoped(SessionRecord::class, new SessionScope())]` limits every model that belongs to a
  session; such a model implements `SessionRecord` and uses the trait `BelongsToSession`.
- The second argument is one scope or a list of them. Every resolver of that model in the class reads only inside
  them, on every read.
- A scope takes its value from what the method is handed, by name: `new ActorScope('actor')` reads the command's
  `actor`. Given nothing, a scope reads its usual name: `new SessionScope()` reads `sessionId`, `new AgentScope()`
  `agentId`, `new InboxScope()` `inboxId`, and `new ProjectScope()` `owner`.
- A path that holds null is refused. A value that may be missing is read through a getter of what the method is
  handed that gives an option, and the scope reads the option: `SaveSharePreviewCommand::chosenGatewayId()` lets
  `GatewayConfigurationScope` keep the chosen gateway, or the default when none was chosen.
- A value that is not on what the method is handed, such as who is signed in, is named with
  `Bind::inEntry('authentication', 'actor')`.
- A scope may be given by its class name when it needs no value: `AuthenticatedActor::class`.
- A property's own `#[Scoped]` adds to its class's scopes. A property that must read outside them says so:
  `#[Scoped(ChatResolver::ADDRESSED_TO, reset: true)]`.
- A scope is inherited. A scope on a base class or on an interface holds for every class under it, so a rule that
  every class of a group needs is written once. `ChatCommandHandler` carries `#[Scoped(Chat::class, new InboxScope())]`,
  so every chat handler reads the chat of the inbox its command names, and a chat command names that inbox `inboxId`.
  The interface `ActiveChatHandler` carries the `Active`; a handler implements it when it works only in a
  chat that is not being removed. Such a handler writes no scope and no `#[Bind]` for the chat: its property is only
  `#[Lock, Load('activeMembers')] private ChatResolver $chat`.

The scopes to pick from are in `app/Support/Resolver/Scopes`:

- by whom or where: `ActorScope`, `ProjectScope`, `AgentScope`, `SessionScope`, `InboxScope`;
- by who is signed in: `AuthenticatedActor`, `AuthenticatedUser`, `AuthenticatedAgent`, and `ProjectTargetScope` for
  the project a command targets;
- by a value: `IdScope`, `VersionScope`, `PageScope`, `NameScope`, `StatusScope`, `TypeScope`, `DeletedScope`;
- a condition of the model by its resolver's constant: `InboxResolver::ATTACHED_TO` (see "Scopes by name").
- `Active` for records that are active, such as an inbox that is not being removed.

A scope applies a named condition that the model itself declares (a `#[Scope]` method), such as `ownedBy` for
`ActorScope` and `inProject` for `ProjectScope`. A scope on a model that does not declare its condition is refused.

Write a new scope only for a meaning none of these can say. A scope for one domain's own relation stands beside that
domain's resolvers, such as `Domain\Questions\Resolvers\Scopes\QuestionScope` and
`Domain\Profiles\Resolvers\Scopes\ProfileDraftScope`.

## A record that may be missing

- A resolver property with no attribute must find its record: reading it refuses when the record is missing. This is
  the usual form.
- `#[Optional]`: the record may be missing, and the handler deals with that.
- A scope may name the refusal for a missing record when the model's own refusal says too little: it implements
  `App\Support\Resolver\Contracts\RefusingSourcedScope` and gives `missing($context)`, such as
  `Domain\Profiles\Resolvers\Scopes\ProfileScope`, which keeps the profile of the command's key and refuses an unknown
  key as `ProfileMissing`: `#[Scoped(Profile::class, new ProfileScope())]`.
- A handler for which a missing record is no fault implements `App\Bus\Contracts\ContinuesGracefully`, a marker with no
  methods. Before its `handle` runs, each record it must find is looked for. When one is missing, `handle` is not
  called, the command answers nothing, and the skip is logged with the handler and the model. Use it only where
  nothing is wrong, such as a mark that arrives for a chat that was just removed.
- Inside such a handler the record is always there: no option, and no check that it exists.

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
- A command that acts on one record carries its id, such as `taskId`, and its handler reads it through a resolver
  property: `#[Bind, Lock] private TaskResolver $task`. `handle` takes only its command.
- A command that works inside a project implements `ProjectTarget` with an `owner()` that says which project. The
  journal then checks that the sender may write in that project, and `ProjectTargetScope` keeps the handler's reads
  inside it.
- When a command's policy checks a record, the journal checks the record the handler reads through its one-record
  resolver of that model, before `handle` runs. A handler whose policy needs a record and that reads no such record
  is refused when the journal starts.
- `tests/Architecture/CommandGroupTest.php` fails on a command that does not extend its domain's base, and on one
  that carries a `projectId` without `ProjectTarget`.

## Pages and states

- A page's values are read through resolvers too. The page is what its resolvers are handed, so a scope reads the
  page's selection and its page number from it.
- A state's method that receives an event may take resolvers after the event:
  `onSessionProjectAdmitted(SessionProjectAdmitted $event, #[Bind('sessionProjectId')] SessionProjectResolver $admission)`.
  They read from that event.
- A listener that runs inside the command's transaction is built with its event, so its scopes read the event the
  way a handler's scopes read its command.

## No repository and no reading helper

- A class that only reads records for others has no place: no repository, no catalogue, no eligibility class, no
  reader service. Each read goes to one of these, in this order:
  1. A record that belongs to one the class holds: a relation on the model (`$phase->tasks`).
  2. A question a record can answer from its own row and loaded relations: a method on the model.
  3. Records read by an id or a scope of what the method is handed: a resolver property.
  4. Records read by an id the class holds: a static read, `XResolver::one($id)`, `option`, `collection`, with
     `->locked()` to lock.
  5. A change: the command that already makes it.
- Behaviour that several models or commands share is a trait or a base class method, never a class of its own that reads
  or changes records; a class a handler uses only works from what it is handed (see "What a command handler may use").

## A class handed its values

A class that gets its values as method arguments, such as a list given an agent id and the words searched, reads by
these, in order, and never through a resolver of its own built from those values:

1. A relationship of a record it holds.
2. A method of a model that answers from its own row and loaded relationships.
3. A static read by id: `XResolver::one($id)`, `option`, `collection`, and `->locked()` to lock.
4. Otherwise the read moves up into the handler, page, state or tool that has the values, as a resolver property.

A class a command handler uses reads no records at all, not even by these: the handler reads them and hands them
over (see "What a command handler may use").

A page data resolver under an Http folder may select what its page needs. It is the only place a resolver reads by
values it was handed.

## How such a class is laid out

`composer lint` writes this layout, and `composer lint:check` fails on a class that is not written so.

- Above the class stands each `#[Scoped(...)]` under the divider `// ----------[ Scopes ]----------`, on one
  line when it fits and else one scope to a line. Then the other attributes, such as `#[Atomic]`, under
  `// ----------[ Attributes ]----------`. The class's comment comes last, straight above the class; a comment with
  `@extends`, `@implements` or `@template` stands first, above the dividers, where PHPStan reads it.
- In the constructor the resolvers come first, under `// ----------[ Resolvers ]----------`, with a blank line
  between them. Everything else follows under `// ----------[ Dependencies ]----------`.
- A resolver's attributes stand on one line in this order: `#[Optional, Bind('restartId'), Lock, Load('sessions')]`.
- A resolver property is named after its record: `$session`, `$agent`, `$inbox`, in the plural for a collection or a
  page.
- The constructor's comment gives each resolver its type, in the order of the properties:
  `AgentResolver<Agent>` for one record, `AgentResolver<Option<Agent>>` for an optional one,
  `AgentResolver<Collection<int, Agent>>` for a collection and `AgentResolver<LengthAwarePaginator<int, Agent>>` for
  a page.

## What the test refuses

`tests/Architecture/ResolverShapeTest.php` checks every class that uses a resolver and fails on each place that
breaks a rule.

- A class calls `resolve()`, `exists()` and narrowings on a resolver property, and nothing else. A narrowing returns
  the resolver, whether the scope trait wrote it or the resolver declares it by hand.
- A resolver hands out no query: no public method of it returns a builder or a relationship, unless it only narrows a
  query it is handed.
- It does not carry `#[Resolver]` on a model resolver; that attribute marks the older way.
- A resolver that may find nothing is not read with `resolve()->getOrThrow(...)`. Ask for one record, which refuses a
  missing one itself.
- A resolver has no method that takes a project, an agent, a session or an actor. A scope says that.

## Moving an old read onto a resolver property

A class that still calls a resolver's method with arguments is moved one read at a time. Check these questions in
order and stop at the first yes.

1. **Is it one record by an id the command, event or route carries?** Inject `#[Bind] private AccountResolver
   $account` and read `$this->account->resolve()`. For an id under another name write `#[Bind('ownerAccountId')]`.
2. **Does the record belong to one the class already holds?** Read it through that record's relationship, and load
   it with `#[Load(...)]`.
3. **Is it the records of the signed-in actor, of the project, or of an agent, session or inbox the command names?**
   Put that scope on the class with `#[Scoped(Model::class, [...])]` and inject the resolver as optional, a
   collection or a page.
4. **Is it a condition of those records, such as active or between two records?** Call the resolver's narrowing named
   as the model's condition is named, with the values it takes, before `resolve()` or `exists()`.
5. **Is it a read none of the scopes can say?** Write a scope class for it beside the resolver, using the model's own
   conditions, and name it in `#[Scoped]`.
6. **Does the value come from an argument of a service or a repository method?** The read belongs to the handler,
   page or tool that has that value. Move it there; the service keeps only what it does with the records, or goes.

After a batch run `ResolverShapeTest`: the number of its findings must have gone down.
