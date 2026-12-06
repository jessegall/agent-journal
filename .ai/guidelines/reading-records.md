# Reading records: resolvers and scopes

This guideline holds only what is built: each rule joins it in the change that makes it work.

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
- A value of the running command, event, route or page is an `EntryValue` with its path, such as `new IdScope(new EntryValue('command.phaseId'))`. A one-off source is built in place; only a source many classes use gets a class.
- A scope applies the model's own named Eloquent predicate, the same one its makers use, so one meaning has one query: `ActorScope` calls `ownedBy`, `ProjectScope` `inProject`, `StatusScope` `withStatus`, `MessageScope` `ofMessageId`. A resolver holds no restricting method of its own.
- Both scope validators implement `ScopeValidator`: `validate($scopes)` makes each scope given by its class name, refuses the first that is not valid and returns the scopes. `new ScopeTargetValidator($resolver)->validate($scopes)` refuses with `ScopeRefused` a scope whose predicate the resolver's model does not declare (a `#[Scope]` method or a `scope<Name>` method) and a scope given by class name that takes arguments. A status or type of another model fails on the predicate's own parameter type.
- A new scope needs a meaning none of these scopes can express. Add it to the folder, not beside it.
- A scope with a source (`ActorScope`, `ProjectScope`, `AgentScope`, `SessionScope`, `IdScope`, `VersionScope`, `PageScope`) implements `SourcedScope`, and says with `acceptsSourceOf()` which model a resolver source may read: an actor scope takes a resolver of an actor, such as `new ActorScope(new UserResolver(scopes: [...]))`; an id scope takes only entry values.
- `new ScopeSourceValidator($entries)->validate($scopes)` validates the sources before anything reads: each entry value path must name public typed properties of the entry's classes (`command.version.revision`), and each resolver source must read a model its scope accepts. It refuses with `EntryValueRefused`, naming the first word that does not fit.

## The resolver context

- `ResolverContext` is what the running entry knows: its values by name (`command`, `event`, `route`, `page`, and `authentication` as an `Authentication` holding the signed-in `ActorReference`), the project it works in, and the page of records it asks for. `value(new EntryValue('command.projectId'))` reads a path, and a missing word is refused, never guessed.
- `AuthenticatedActor`, `AuthenticatedUser` and `AuthenticatedAgent` resolve the signed-in actor from the context with their own return type, so no caller casts. A signed-in agent where a user is needed is refused with `ScopeTargetRefused`, and an entry signed in as no one with `ActorContextMissing`.

## Model resolvers and their delegates

- A model's target resolver, such as `ProjectFolderResolver`, has one constructor, shared by every target: `new ProjectFolderResolver(scopes: [...])` names the records it is limited to. A bare target reads nothing: it is a source for a scope, until a maker gives it a delegate.
- A model resolver delegates its read to one delegate, a `ModelResolverDelegate` from `app/Support/Resolver/Delegates`: `OneResolver` for one record (none is refused), `OptionResolver` for a record or none, `CollectionResolver` for every record and `PaginatorResolver` for a page. `resolve()` stands once, on `ModelResolver`. The makers by id stand there too, for every model resolver: `one($id)`, `option($id)`, `collection(...$ids)` and `paginator($page, ...$ids)`. Each calls `delegateTo(ModelResolverDelegate $delegate)`, which code outside may call as well. A resolver's own maker of a hand-written read uses `self::reading(static fn (JournalBuilder $query) => ...)`, never `new self(...)`.
- A class asks for a resolver with its constructor parameter's type and one attribute that names what it resolves as: `#[ResolvesAs(ModelResolver::COLLECTION)] private ProjectFolderResolver $folders`. The attribute takes one of the constants `ModelResolver::ONE`, `OPTION`, `COLLECTION` and `PAGINATOR`, which hold the delegate classes. The container builds that delegate inside the parameter's scopes and hands it to the resolver's `delegateTo()`. A command handler is built with these resolvers. A model resolver parameter with neither `#[ResolvesAs]` nor `#[Locked]` is refused with `ResolverInjectionRefused::withoutResolvesAs`, which names the parameter.
- A resolver's `@method` lines are plain instance methods, written for an editor: one word for the return type and no type arguments. The type check takes each maker's exact types from its scope method, through `Tests\Architecture\PhpStan\ResolverScopeMethodExtension`.
- `php artisan make:resolver <model>` writes the resolver with its `modelClass()`, and running it again rewrites only the `@method` lines at its top. A resolver has no generated code beside it.

## Locks

- A read locks its records only through the builder's `locked()`, with a `ReadLock`: `ReadLock::Update` (the default, as the model locks), `ReadLock::KeyShare` (others may read, a delete waits) or `ReadLock::SkipLocked` (a worker claiming due records passes over those another holds). No code outside `app/Support/Eloquent` writes a lock clause of its own; `tests/Architecture/RawLockTest.php` fails on one.
- A class that changes records it reads marks the resolver it injects for them `#[Locked]`, or `#[Locked(ReadLock::KeyShare)]` and `#[Locked(ReadLock::SkipLocked)]` for the other modes: every read made through that resolver locks its records. An unmarked resolver locks nothing.

## Asking whether records exist

- Every resolver, whatever it resolves as, has `exists()`: one EXISTS query on the records `resolve()` would read, reading none of them. Ask it instead of resolving and counting.
- A resolver made from a scope or from ids answers it; one made from a hand-written read closure refuses it with `RecordSelectionRefused`. Give that maker a scope before asking.

## Scopes declared on a class

- A class declares the scopes its resolvers read inside with `#[Scoped(Model::class, [scopes])]`, once per model: `#[Scoped(ProjectFolder::class, [ProjectTargetScope::class])]`. Every resolver of that model the class is built with reads only those records, on every query it makes.
- A resolver that resolves as one record or as an option and has no scope, neither its own nor its class's for that model, reads the record the command targets: the id the command carries for that model, `command.taskId` for a `TaskResolver`. Write `#[Scoped(Task::class, [new IdScope(...)])]` only when the id has another name or comes from elsewhere. When the command carries no id for that model but names exactly one record the model has a predicate for (`sessionId` with `ofSession` on a session switch), the resolver reads the records that belong to it, through `RelationScope`; a state of them is a narrowing at the read, such as `$this->turn->live()->resolve()`. Two fitting ids are written out.
- A scope may read a column of a record an earlier resolver property of the same class resolves, by that property's name: `new IdScope(new EntryValue('turn.session_id'))` on the session, where `turn` is the class's own `SessionTurnResolver`. The property it names stands before it in the constructor, and the column is one the model documents with `@property`; the bus refuses any other path when it compiles. The id is read when the record is, so the earlier property is not read before its turn; when it resolves as an option and is empty, the scope keeps no record.
- Scopes stand on the class, never on a property by default. Only a resolver parameter that needs other scopes than its class declares states its own full list, which replaces the class's for that parameter: `#[Scoped([AuthenticatedActor::class])]`, or `#[Scoped]` for none. A list on a property whose class declares none for that model is refused by the test below.
- The doc type of a resolver property follows its attribute exactly, so an editor and the type check both know what `resolve()` gives: `@param AgentResolver<Agent> $agent` for `OneResolver`, `AgentResolver<Option<Agent>>` for `OptionResolver`, `AgentResolver<Collection<int, Agent>>` for `CollectionResolver` and `AgentResolver<LengthAwarePaginator<int, Agent>>` for `PaginatorResolver`. `php tools/refactoring/resolver-shapes.php --docs` writes every missing or wrong one.
- `ResolverContext` holds only the running entry's values by name, given by the entry: `command`, `event`, `page` (a `PageEntry`) and `authentication` when someone is signed in. It knows no type of its own and nothing switches on one.
- A scope reads its value along a path of public properties and getters, such as `command.owner` or `page.selection.owner`, and takes exactly one type (`ProjectScope` a `ProjectOwner`, `ActorScope` an `ActorReference`, `IdScope` a string). A value is answered by the object that holds it; a source that gives an empty Option keeps no record, and a missing value refuses the read with `EntryValueRefused`.
- Each scope applies itself with `restrict()`, through the model's named predicate.

## Pages and states

- A page prop's resolver is built through `ResolverFactory` with the page's entry, `page.selection` and `page.pagination`, and who is signed in.
- A state's event method may take resolvers after its event: `onSessionProjectAdmitted(SessionProjectAdmitted $event, #[ResolvesAs(ModelResolver::ONE)] SessionProjectResolver $admission)`. The engine builds them for that event (the `event` entry), inside the scopes the state class and the parameter declare.

## The layout of a class that injects resolvers

`tests/Architecture/ResolverConstructorTest.php` fails on a class that injects a model resolver, a handler, a state, a page or a service, and is not written this way; `php tools/refactoring/resolver-constructors.php --apply` writes it, as the last step of `composer lint`:

- The resolvers come first, under the divider `// ----------[ Resolvers ]----------`, with a blank line around the divider and between resolvers. The other dependencies follow under `// ----------[ Dependencies ]----------`, with no blank line between them and one after the last.
- A resolver's attributes stand on one line, `#[ResolvesAs(ModelResolver::ONE), Locked]`; a property's own `#[Scoped]` list joins that line when it fits the width and takes its own line when it does not.
- A resolver property is named after the last word of its resolver before `Resolver` (`$folder`, `$worktree`, `$agent`), the plural for a collection or a page, and the word before it when that name is taken (`$machine` for a second folder resolver). Two properties of one resolver keep their own names.
- The constructor's doc comment gives each resolver the type its attribute names.
- Every model resolver of the class stands under Resolvers and gets its short name, whatever its attribute.
- Above the class, each `#[Scoped(Model::class, [...])]` stands under `// ----------[ Resolver Scopes ]----------`, one scope to a line and a blank line between lists, then `// ----------[ Class ]----------` with the class's doc comment, a blank line and the other attributes under it. A class with neither a doc comment nor another attribute has no Class divider.
- Pint's rules for multi-line argument lists and for a blank line after a doc comment are off, because Pint cannot skip part of a file; `composer lint:check` fails on a class the formatter would change.

## The rules a test holds

`tests/Architecture/ResolverShapeTest.php` judges every model resolver and every class that uses one. What breaks a rule today is in its baseline, which only shrinks: a new class follows every rule from its first line.

- Injected: the parameter names what it resolves as with `#[ResolvesAs]`, has the doc type that attribute gives, carries no `#[Resolver]` attribute, is a promoted constructor property in a bus handler, and has no `Resolver` in its name. `#[Locked]` stands only on a model resolver property, and a property's own `#[Scoped]` list only where its class declares a list for that model.
- Used: a class calls only the resolver's own narrowings that take nothing (`removed()`), `resolve()` and `exists()`. It calls no maker (`one($id)`, `forProject(...)`, `locked()`, `refusing()`, `optional()`), no static read on a resolver, no `withScope(fn ...)` and no `withoutScope(...)`, and lowers no id before a read. A property that needs other scopes states its own `#[Scoped([...])]` list.
- Read: a resolver that resolves as an option is not read with `resolve()->getOrThrow(...)`: it resolves as one record, which refuses a missing one by the resolver's own `missing()`. The formatter converts it.
- Defined: a resolver has no method that takes a context a scope gives (a project, agent, session or actor id, an `ActorReference`, `User`, `Agent`, `Project` or `AgentSession`), no narrowing with an argument, no name with a lock or purpose word (`locked`, `forUpdate`, `keyShared`) or `of`, and no `restrictTo...` method.

## Moving a read onto a resolver property

A class that still calls a maker on a resolver is moved one read at a time. Check these questions in order and stop at the first yes.

1. **Is it one record by an id the command, event or route carries?** Inject `#[ResolvesAs(ModelResolver::ONE)] private AccountResolver $account` and read `$this->account->resolve()`: with no scope it reads `command.accountId`. For an id under another name declare `#[Scoped(Account::class, [new IdScope(new EntryValue('command.ownerAccountId'))])]` on the class; a missing record is refused as the resolver's `missing($id)`. For an id that may be absent, give the command a getter that returns an `Option` (`replacedRuleId()`), name it in the path, resolve as an `OptionResolver` and ask `exists()`. For an id that is a column of a record the class already reads, name that property in the path: `#[Scoped(AgentSession::class, [new IdScope(new EntryValue('restart.session_id'))])]` with the session declared after `$restart`. A record that is only there to give the id, such as the unlocked restart whose agent is locked first, is a property of its own (`$found`).
2. **Is it the records of the signed-in actor, the targeted project, or an agent or session the entry names?** Put that scope on the class with `#[Scoped(Model::class, [...])]` and inject the resolver with the delegate the caller needs.
3. **Is it a status or type of those records?** Give the resolver a narrowing that takes nothing, made with `within(new StatusScope(...))`, and call it before `resolve()`. A narrowing has the name of the model predicate it applies: `active()` for `active`, never a second word for it.
4. **Is it a read no scope of the folder expresses, such as a search with an order?** Write a scope class for it beside the resolver, with the model's own predicates, and name it in `#[Scoped]`.
5. **Does the value come from a method argument of a service or repository?** The read belongs to the caller that holds the value as an entry value: move it there, and the service keeps only what it does with the records.

After each batch run `php tools/refactoring/resolver-shapes.php --write`: the baseline must have shrunk.

