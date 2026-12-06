# Reading records: resolvers and scopes

This guideline holds only what is built: each rule joins it in the change that makes it work.

## Commands belong to a group

- Every command implements its subject's command group, always named in the singular: `<Subject>\Contracts\<Singular>Command`, such as `Domain\Tasks\Contracts\TaskCommand` and `App\Projects\Contracts\ProjectCommand`. A group name is never plural.
- A command that acts inside one project carries its `projectId` and implements `App\Projects\Contracts\ProjectCommand`, whatever its subject.
- `tests/Architecture/CommandGroupTest.php` fails on a command that breaks either rule. Commands written before the rule are in its baseline, which only shrinks: give a new command its interfaces when you write it, and take a command out of the baseline when you give it them.

## The scope catalogue

- A read is restricted by scopes from `app/Support/Resolver/Scopes`, never by a scope class written for one read. Pick from the catalogue:
  - the four dimensions, each taking where its value comes from: `ActorScope`, `ProjectScope`, `AgentScope`, `SessionScope`;
  - the named combinations for what recurs: `AuthenticatedActor`, `AuthenticatedUser`, `AuthenticatedAgent` and `CommandTarget`;
  - the value scopes: `IdScope`, `VersionScope`, `PageScope`, `NameScope`, `StatusScope`, `TypeScope`, `DeletedScope`.
- A value of the running command, event, route or page is an `EntryValue` with its path, such as `new IdScope(new EntryValue('command.phaseId'))`. A one-off source is built in place; only a source many classes use gets a class.
- A subject resolver supports a scope by implementing the contract the scope names in `Scopes/Subjects` (`ProjectSubject`, `StatusSubject` and the rest). Its method applies the model's own named predicate, the same one its makers use, so one meaning has one query.
- `ScopeCatalogue::checked($subject, $scopes)` refuses with `ScopeRefused` a scope the subject does not support, a scope given by class name that takes arguments, and a status or type that is not the subject's own.
- A new scope needs a meaning no catalogue scope can express. Add it to the catalogue, not beside it.

## Subject resolvers and their readers

- A model's subject resolver, such as `ProjectFolderResolver`, has one constructor, shared by every subject: `new ProjectFolderResolver(scopes: [...])` names the records it is limited to. A bare subject reads nothing: it is a source for a scope, or the start of a reader.
- A reader is the subject in one result shape: `RecordResolver`, `OptionResolver`, `CollectionResolver` or `PaginatorResolver`. Inside a resolver, a maker builds one with `self::reading(static fn (JournalBuilder $query) => ...)`, never with `new self(...)`.
- A class asks for a reader by its constructor parameter's type alone, the subject and the shape: `private ProjectFolderResolver & CollectionResolver $folders`. A command handler is built with these readers. A parameter typed as a bare subject resolver is refused with `ResolverInjectionRefused::notSubjectAndShape`, which names the parameter.
- `php artisan make:resolver <model>` writes the subject and its generated `Generated/<Model>ResolverMakers` trait, and running it again rewrites only the generated parts. Never edit a generated trait by hand: change `stubs/resolver-makers.stub` and run it again.
