# Reading records: resolvers and scopes

This guideline holds only what is built: each rule joins it in the change that makes it work.

## Why records are read through resolvers

A resolver is the one way a class reads a record from the database. A class says what it needs in its constructor, with a few attributes, and the journal reads it for that class.

- **A read cannot leave its bounds by mistake.** The scopes a class declares limit every read it makes: to the signed-in actor, to the project the command works in, to one session. Code that reads never repeats those conditions, so it cannot forget one and show a record of another project or another actor.
- **You see what a class reads by looking at its constructor.** One line says which record, by which id, whether it may be missing, whether it is locked and what is loaded with it. There is no query to find further down in the code.
- **Locks are taken the same way everywhere.** `#[Lock]` locks the record and everything read through its relationships, in one known way. No class writes a lock clause of its own, so two changes of one record cannot miss each other.
- **One meaning has one query.** A scope applies the model's own named condition, the same one every other read uses. The meaning of "active" or "of this project" is written once, on the model.
- **A missing record is refused the same way.** A record that should be there and is not is refused by its resolver with that record's own refusal, so no class invents its own check.
- **Handlers stay short.** Reading is declared, not written, so a handler holds only what its action does.

## Entities, groups and targets

- Everything that belongs to a domain is an `App\Entity`. Every domain has its own entity interface in its root that extends it: `Domain\Tasks\TaskEntity`, `App\Projects\ProjectEntity`. It says only that a class belongs to that domain, and only classes inside the domain implement it.
- `App\Bus\CommandEntity` extends `Entity` and is the base of every command group; `App\Bus\CommandTarget` extends `CommandEntity` and is the base of every target:

```
Entity
├─ ProjectEntity extends Entity
│  ├─ ProjectCommand extends ProjectEntity, CommandEntity
│  └─ ProjectTarget extends ProjectEntity, CommandTarget
└─ CommandEntity extends Entity
   └─ CommandTarget extends CommandEntity
```
- Every domain has an abstract base command class in its root, `<Domain>\<Singular>Command`, that every command of the domain extends: `abstract readonly class ProjectCommand extends Command implements CommandEntity, ProjectEntity`, and `RemoveProjectCommand extends ProjectCommand`. Its name is always singular, and `ProjectCommand` is only the Projects domain's base. A domain's event groups extend its entity too: `ProjectFolderEvent extends Event, ProjectEntity`.
- A target interface sits in its domain's root beside the entity and carries the id of the record a command acts on: `TaskTarget` carries `taskId`, `ProjectTarget` carries `projectId`. Targets are shared, so a command implements the targets of every record it acts on, whatever its domain: `DeleteTaskCommand implements TaskCommand, TaskTarget`, `CreateTaskCommand implements TaskCommand, ProjectTarget`.
- A target interface extends its domain's entity and `CommandTarget`, names its model in `MODEL`, and comes with a trait that reads the record locked, in a method named `read` and the target's name: `ProjectTarget` with `ReadsProjectTarget`, which gives `readProjectTarget()`. A command that implements a target uses its trait.
- `$command->targetOf(ProjectTarget::class)` reads one target's record, none when it names none, such as a project target that names Global. Never look a target's record up by hand.
- The bus authorizes a command on its target whose `MODEL` is the policy's model, read then and only then, and hands that record to the handler; with no such target it authorizes on the model class. A record policy needs a command that implements a target of its model, such as `FinishTaskCommand implements TaskTarget` with `ReadsTaskTarget`.
- The project guard checks every `ProjectTarget` command, and `ProjectTargetScope` keeps a handler's reads to the targeted project.
- `tests/Architecture/CommandGroupTest.php` fails on a command that does not extend its domain's base command, on a base command outside its domain's entity, on a command that reaches another domain's entity other than through a target and on a command that carries a `projectId` without `ProjectTarget`. Commands written before the rule are in its baseline, which only shrinks: give a new command its interfaces when you write it, and take a command out of the baseline when you give it them.

## The scopes

- A read is restricted by scopes from `app/Support/Resolver/Scopes`, never by a scope class written for one read. Pick from these:
  - the four dimensions, each taking where its value comes from: `ActorScope`, `ProjectScope`, `AgentScope`, `SessionScope`;
  - the named combinations for what recurs: `AuthenticatedActor`, `AuthenticatedUser`, `AuthenticatedAgent` and `ProjectTargetScope`;
  - the value scopes: `IdScope`, `VersionScope`, `PageScope`, `NameScope`, `StatusScope`, `TypeScope`, `DeletedScope`.
  - `InboxScope` for the records of an inbox, and `PredicateScope('active')` for a model's own predicate that takes nothing, which a resolver's narrowing uses when the state is no status or type (`active()` on `InboxMemberResolver`, the model's own word).
  - A domain's own relation gets a scope class beside its resolvers, such as `Domain\Questions\Resolvers\Scopes\QuestionScope`.
- A value of what the method is handed (the command, event, route values or page) is named by its path, one word for one idea: `Bind`. A scope takes the path as a plain string, `new SessionScope('stoppedSessionId')`, or spelled out as `new SessionScope(new Bind('sessionId'))`, and alone it reads its conventional name: `new SessionScope` reads `sessionId`, `new AgentScope` `agentId`, `new ProjectScope` `owner`. A path never starts with `command.`; a value inside one is `request.sessionId`.
- A scope applies the model's own named Eloquent predicate, the same one its makers use, so one meaning has one query: `ActorScope` calls `ownedBy`, `ProjectScope` `inProject`, `StatusScope` `withStatus`, `MessageScope` `ofMessageId`. A resolver holds no restricting method of its own.
- Both scope validators implement `ScopeValidator`: `validate($scopes)` makes each scope given by its class name, refuses the first that is not valid and returns the scopes. `new ScopeTargetValidator($resolver)->validate($scopes)` refuses with `ScopeRefused` a scope whose predicate the resolver's model does not declare (a `#[Scope]` method or a `scope<Name>` method) and a scope given by class name that takes arguments. A status or type of another model fails on the predicate's own parameter type.
- A new scope needs a meaning none of these scopes can express. Add it to the folder, not beside it.
- A scope with a source (`ActorScope`, `ProjectScope`, `AgentScope`, `SessionScope`, `IdScope`, `VersionScope`, `PageScope`) implements `SourcedScope`, and says with `acceptsSourceOf()` which model a resolver source may read: an actor scope takes a resolver of an actor, such as `new ActorScope(new UserResolver(scopes: [...]))`; an id scope takes only entry values.
- `new ScopeSourceValidator($entries)->validate($scopes)` validates the sources before anything reads: each entry value path must name public typed properties of the entry's classes (`command.version.revision`), and each resolver source must read a model its scope accepts. It refuses with `EntryValueRefused`, naming the first word that does not fit.

## The resolver context

- `ResolverContext` is what the running entry knows: its values by name (`command`, `event`, `route`, `page`, and `authentication` as an `Authentication` holding the signed-in `ActorReference`), the project it works in, and the page of records it asks for. `value(new Bind('projectId'))` reads a path, and a missing word is refused, never guessed.
- `AuthenticatedActor`, `AuthenticatedUser` and `AuthenticatedAgent` resolve the signed-in actor from the context with their own return type, so no caller casts. A signed-in agent where a user is needed is refused with `ScopeTargetRefused`, and an entry signed in as no one with `ActorContextMissing`.

## Model resolvers and their delegates

- A model's target resolver, such as `ProjectFolderResolver`, has one constructor, shared by every target: `new ProjectFolderResolver(scopes: [...])` names the records it is limited to. A bare target reads nothing: it is a source for a scope, until a maker gives it a delegate.
- A model resolver delegates its read to one delegate, a `ModelResolverDelegate` from `app/Support/Resolver/Delegates`: `OneResolver` for one record (none is refused), `OptionResolver` for a record or none, `CollectionResolver` for every record and `PaginatorResolver` for a page. `resolve()` stands once, on `ModelResolver`. The makers by id stand there too, for every model resolver: `one($id)`, `option($id)`, `collection(...$ids)` and `paginator($page, ...$ids)`. Each calls `delegateTo(ModelResolverDelegate $delegate)`, which code outside may call as well. A resolver's own maker of a hand-written read uses `self::reading(static fn (JournalBuilder $query) => ...)`, never `new self(...)`.
- A class asks for a resolver with its constructor parameter's type and says two things with attributes. `#[Optional]` says it resolves as an option, a record or none; `#[Resolve(Resolve::COLLECTION)]` as a collection and `#[Resolve(Resolve::PAGINATOR)]` as a page; without any of them the property resolves as one record. `#[Optional]` is the short form of `#[Resolve(Resolve::OPTIONAL)]`, which means the same and is written as `#[Optional]` by the formatter. `#[Bind]` binds it to an id of what is handed to the method, the command of a handler or the event of a state's method: `#[Bind]` alone to the property's own name with `Id` (`sessionId` for `$session`), `#[Bind('restartId')]` to that value, `#[Bind('request.sessionId')]` to a value inside one. The name must match exactly; the bus refuses the class when it compiles otherwise. A property without `#[Bind]` is bound to no id: it reads through its scopes. The bus builds the delegate inside the parameter's scopes and hands it to the resolver's `delegateTo()`.
- A resolver's `@method` lines are plain instance methods, written for an editor: one word for the return type and no type arguments. The type check takes each maker's exact types from its scope method, through `Tests\Architecture\PhpStan\ResolverScopeMethodExtension`.
- `php artisan make:resolver <model>` writes the resolver with its `modelClass()`, and running it again rewrites only the `@method` lines at its top. A resolver has no generated code beside it.

## Which models have a resolver

- A model has a resolver when code is handed its id: a command, an event or a route names it. An agent, a session, an inbox, a task and a project are such models. Call them parents.
- A model that only exists as part of a parent has no resolver. It is a child: a session's turn and its pending switch, an agent's restart, an inbox's members. A child is read through its parent, which the class already holds: `$session->switch`, `$session->liveTurn`, `$agent->restarts()->findOrFail($command->restartId)`.
- A class that needs a child therefore injects the parent's resolver and nothing for the child. Name the relationships to read with the parent in `#[Load(...)]`, so they come in the same read and under the same lock.
- When a child is one row under a condition, give the parent a relationship with a name of its own for it (`liveTurn` for the turn that is running), never a `where` chain in the class that reads it.
- Never write a new resolver for a child. When you find one, move its reads to the parent's relationships and delete it with its last user.

## Locks

- A read locks its records only through the builder's `locked()`, with a `ReadLock`: `ReadLock::Update` (the default, as the model locks), `ReadLock::KeyShare` (others may read, a delete waits) or `ReadLock::SkipLocked` (a worker claiming due records passes over those another holds). No code outside `app/Support/Eloquent` writes a lock clause of its own; `tests/Architecture/RawLockTest.php` fails on one.
- A record remembers the lock it was read under, and every read through one of its relationships takes that lock by itself; a record claimed with `ReadLock::SkipLocked` reads its relationships for update.
- A class that changes records it reads marks the resolver it injects for them `#[Lock]`, or `#[Lock(ReadLock::KeyShare)]` and `#[Lock(ReadLock::SkipLocked)]` for the other modes: every read made through that resolver locks its records. An unmarked resolver locks nothing.

## Asking whether records exist

- Every resolver, whatever it resolves as, has `exists()`: one EXISTS query on the records `resolve()` would read, reading none of them. Ask it instead of resolving and counting.
- A resolver made from a scope or from ids answers it; one made from a hand-written read closure refuses it with `RecordSelectionRefused`. Give that maker a scope before asking.

## Scopes declared on a class

- A class declares the scopes its resolvers read inside with `#[Scoped(...)]`: first what is scoped, one model, a list of models, or an interface for every model that implements it; then one scope or a list. `#[Scoped(ProjectFolder::class, ProjectTargetScope::class)]`, `#[Scoped(SessionRecord::class, new SessionScope)]`. Every resolver of such a model the class is built with reads only those records, on every query it makes. A model that belongs to a session implements `SessionRecord` and uses `BelongsToSession`.
- `#[Load('projectRecords')]` on a resolver property loads those relationships in the same read as its records, each under the lock its record is read under, so a class that walks them loads none one by one. It names relationships only; a name the model does not declare is refused when the class compiles.
- The resolver constructor formatter moves a single relationship read immediately after a resolve into `Load`. Read the property from the resolved record and keep the null that its model declares.
- Nothing is bound by itself: a resolver reads by an id only where its property carries `#[Bind]`. A bound property still reads inside its class's scopes for that model. A class list never holds an `IdScope`.
- A record that belongs to one the method already holds is read through that record's relationship, by id: `$agent->restarts()->findOrFail($command->restartId)`. Only `find`, `findOrFail` and the like stand on a relationship, never a `where` chain; a record read under a lock reads what belongs to it under that lock too, so the handler writes no lock: `$agent->restarts()->findOrFail($command->restartId)`. A record read by an id that is only a column of a held record is a static read by id: `AgentSessionResolver::one($restart->session_id)->resolve()`, and `AgentResolver::locking()->one($id)->resolve()` to lock. The static reads a class may make are `one`, `option`, `collection` and `paginator`; a resolver's own makers stay out of classes.
- A single relationship of a record a resolver reads is loaded with it: `#[Bind, Lock, Load('agent')] private AgentSessionResolver $session`, then `$session->agent`. The class passes the record around, never the related one beside it. A child that is one row under a condition is a named relationship of its parent (`$session->liveTurn`, `$session->switch`); one call on a record that may be missing is written `$session->switch?->delete()`, and `Option::fromValue(...)` makes an option of it.
- Scopes stand on the class, never on a property by default. Only a resolver parameter that needs other scopes than its class declares states its own full list, which replaces the class's for that parameter: `#[Scoped([AuthenticatedActor::class])]`, or `#[Scoped]` for none. A list on a property whose class declares none for that model is refused by the test below.
- The doc type of a resolver property follows its attribute exactly, so an editor and the type check both know what `resolve()` gives: `@param AgentResolver<Agent> $agent` for `OneResolver`, `AgentResolver<Option<Agent>>` for `OptionResolver`, `AgentResolver<Collection<int, Agent>>` for `CollectionResolver` and `AgentResolver<LengthAwarePaginator<int, Agent>>` for `PaginatorResolver`. `php tools/refactoring/resolver-shapes.php --docs` writes every missing or wrong one.
- `ResolverContext` holds only the running entry's values by name, given by the entry: `command`, `event`, `page` (a `PageEntry`) and `authentication` when someone is signed in. It knows no type of its own and nothing switches on one.
- A scope reads its value along a path of public properties and getters, such as `command.owner` or `page.selection.owner`, and takes exactly one type (`ProjectScope` a `ProjectOwner`, `ActorScope` an `ActorReference`, `IdScope` a string). A value is answered by the object that holds it; a source that gives an empty Option keeps no record, and a missing value refuses the read with `EntryValueRefused`.
- Each scope applies itself with `restrict()`, through the model's named predicate.

## Pages and states

- A page prop's resolver is built through `ResolverFactory` with the page's entry, `page.selection` and `page.pagination`, and who is signed in.
- A state's event method may take resolvers after its event: `onSessionProjectAdmitted(SessionProjectAdmitted $event, #[Bind('sessionProjectId')] SessionProjectResolver $admission)`. The engine builds them for that event (the `event` entry), inside the scopes the state class and the parameter declare.

## The layout of a class that injects resolvers

`tests/Architecture/ResolverConstructorTest.php` fails on a class that injects a model resolver, a handler, a state, a page or a service, and is not written this way; `php tools/refactoring/resolver-constructors.php --apply` writes it, as the last step of `composer lint`:

- The resolvers come first, under the divider `// ----------[ Resolvers ]----------`, with a blank line around the divider and between resolvers. The other dependencies follow under `// ----------[ Dependencies ]----------`, with no blank line between them and one after the last.
- A resolver's attributes stand on one line, `#[Optional, Bind('restartId'), Lock, Load('sessions')]`, in that order; the formatter leaves out `Resolve::ONE` and writes a bind to the property's own name with `Id` as `Bind`. A property's own `#[Scoped]` list joins that line when it fits the width and takes its own line when it does not.
- A resolver property is named after the last word of its resolver before `Resolver` (`$folder`, `$worktree`, `$agent`), the plural for a collection or a page, and the word before it when that name is taken (`$machine` for a second folder resolver). Two properties of one resolver keep their own names.
- The constructor's doc comment gives each resolver the type its attribute names.
- Every model resolver of the class stands under Resolvers and gets its short name, whatever its attribute.
- Above the class, each `#[Scoped(Model::class, [...])]` stands under `// ----------[ Resolver Scopes ]----------`, on one line when its list fits the width and else one scope to a line, with a blank line between lists, then the class's doc comment, a blank line and the other attributes.
- Pint's rules for multi-line argument lists and for a blank line after a doc comment are off, because Pint cannot skip part of a file; `composer lint:check` fails on a class the formatter would change.

## The rules a test holds

`tests/Architecture/ResolverShapeTest.php` judges every model resolver and every class that uses one. What breaks a rule today is in its baseline, which only shrinks: a new class follows every rule from its first line.

- Injected: the parameter has the doc type its `#[Resolve]` gives, one record with none, carries no `#[Resolver]` attribute, is a promoted constructor property in a bus handler, and has no `Resolver` in its name. `#[Lock]` stands only on a model resolver property, and a property's own `#[Scoped]` list only where its class declares a list for that model.
- Used: a class calls only the resolver's own narrowings that take nothing (`removed()`), `resolve()` and `exists()` on a resolver property. It calls no maker on one (`one($id)`, `forProject(...)`, `locked()`, `refusing()`, `optional()`), no static read on a resolver other than a read by id (`XResolver::one($id)`, `option`, `collection`, `paginator`, `locking()`), no `withScope(fn ...)` and no `withoutScope(...)`, and lowers no id before a read. A property that needs other scopes states its own `#[Scoped([...])]` list.
- Read: a resolver that resolves as an option is not read with `resolve()->getOrThrow(...)`: it resolves as one record, which refuses a missing one by the resolver's own `missing()`. The formatter converts it.
- Defined: a resolver has no method that takes a context a scope gives (a project, agent, session or actor id, an `ActorReference`, `User`, `Agent`, `Project` or `AgentSession`), no narrowing with an argument, no name with a lock or purpose word (`locked`, `forUpdate`, `keyShared`) or `of`, and no `restrictTo...` method.

## Moving a read onto a resolver property

A class that still calls a maker on a resolver is moved one read at a time. Check these questions in order and stop at the first yes.

1. **Is it one record by an id the command, event or route carries?** Inject `#[Bind] private AccountResolver $account` and read `$this->account->resolve()`: it reads `accountId`. For an id under another name write `#[Bind('ownerAccountId')]`; a missing record is refused as the resolver's `missing($id)`. For an id that may be absent, give the command a getter that returns an `Option` (`replacedRuleId()`), bind it, add `#[Resolve(Resolve::OPTIONAL)]` and ask `exists()`. For an id that is a column of a record the method already holds, read it there: `AgentSessionResolver::one($restart->session_id)->resolve()`, or let the command carry that id too.
2. **Is it the records of the signed-in actor, the targeted project, or an agent or session the entry names?** Put that scope on the class with `#[Scoped(Model::class, [...])]` and inject the resolver with the delegate the caller needs.
3. **Is it a status or type of those records?** Give the resolver a narrowing that takes nothing, made with `within(new StatusScope(...))`, and call it before `resolve()`. A narrowing has the name of the model predicate it applies: `active()` for `active`, never a second word for it.
4. **Is it a read no scope of the folder expresses, such as a search with an order?** Write a scope class for it beside the resolver, with the model's own predicates, and name it in `#[Scoped]`.
5. **Does the value come from a method argument of a service or repository?** The read belongs to the caller that holds the value as an entry value: move it there, and the service keeps only what it does with the records.

After each batch run `php tools/refactoring/resolver-shapes.php --write`: the baseline must have shrunk.

