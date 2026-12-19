# Data, Dto or Resource: where the values go decides

A Spatie value class takes its base only from where its values go. Choose it when you write the class.

- **Data**: its values leave the server or are stored and read back. That covers:
  - a page object, a `#[TypeScript]` type, an MCP tool result or a JSON response;
  - a model cast or custom cast column, a command receipt (what a handler's `handle()` returns);
  - a queued job, an event, an agent state's saved values, a file the journal writes and reads (a `Declarations` folder);
  - anything held inside one of these.
- **Resource**: the Data that stands for a model. Only the model makes it, through its own method (`$task->asResource()`, which is `TaskResource::from($this)`); nothing outside the model builds one. It may be sent out of the journal or used inside it, such as handed by a command handler to a class it uses, but it is never stored and read back. A value that stands for a model but is stored stays Data. What a domain's API gives back is this same Resource, under the small contract it implements, such as `MessageContract`.
- **Dto**: its values never leave the server and are never stored. Values coming in (a request's input, a parsed command output, a Docker answer) may be a Dto.
- A Dto is never named `...Data`. Name it for what it is (`DefaultAccountLabel`, `CheckoutFileOutput`), not for its base.
  The values of a command or of a model's own change are the exception: they are `<Verb><Model>Data`, also as a Dto
  (`CreateFirstUserData`).
- Each kind lives in its subject's own folder: `Data/`, `Dto/` or `Resources/`.
- Properties: a Dto has every property readonly. A Data or Resource never has a readonly property outside its constructor, because Spatie fills body properties after construction and a readonly one silently stays empty. Promoted constructor parameters may be readonly in both.
- A collection is typed `array` or `Collection` with `#[DataCollectionOf(X::class)]`, never `DataCollection`.

Every value class extends the journal's own base: `App\Engine\Data\JournalData`, `JournalDto` or `JournalResource`,
never Spatie's directly (`JournalBaseValidator`, `php tools/refactor journal-bases --apply`). A value class is built
with `::from()`, when it is a Data or a Resource, never by hand with `new` outside its own class (`HandBuiltValueValidator`, `php tools/refactor
value-from --apply`); a class whose constructor values are not public, or that carries a cast or an input name mapper,
keeps `new`. A Dto is built with `new` and its values, as nothing casts them; only one object, such as a request or another
value, is handed to its `::from()`, never an array we key ourselves (`KeyedDtoValidator`, `php tools/refactor keyed-dtos
--apply`). An MCP tool builds its Data with `XData::from($request)`: `JournalData` and `JournalDto` read the tool's
arguments through `fromTool()`, which a Data overrides when it reads them its own way, such as a list that becomes a map. No tool builds one any other
way, not in a method of its own either (`ToolDataValidator`, `php tools/refactor tool-data --apply`).

The validation attributes of a property stand together in one list, and an attribute that is no check, such as a cast,
stands outside it (`ValidationAttributeListValidator`, `php tools/refactor validation-attribute-lists --apply`). A text
that may be empty says so with `#[Present]`. A check of our own is one attribute class that is its own rule.

```php
#[Trimmed]
#[Filled, Max(120)]
public readonly string|Optional $name,
```

`DataExitValidator` traces where each class's values go and fails on a wrong base or a Dto named Data. `php tools/refactor data-bases` shows the diff of the same faults, and `--apply` switches the bases and moves the classes with every reference.


A method returns the shape its callers use. An optional cursor returns an `Option<string>` from its
request getter, so each caller can pass it on directly. Put sentinel conversion and defaults that belong to the value in the method
that produces it. `SourceShapedValueScan` checks ternaries, matches and fallbacks that reshape method results.

Two values of one class are compared by asking one of them, never by comparing one property or method of both: its class
is an `App\Engine\Domains\Contracts\InstanceComparator`, writes `equals()` itself and takes `doesNotEqual()` from the
trait `ComparesInstances`. Where only a part of the value counts, the class has a question of its own
(`$reference->namesSameEntryAs($other)`). A value that may be missing is compared from the known side or through its
Option. An enum case is the other case, so an enum keeps `ComparesSelf`; a model and its Resource stand for a record
(`InstanceComparisonValidator`, `php tools/refactor instance-comparisons --apply`).

A Data says only what it has: `::from([...])` and a builder leave out every value that is none, null, an empty list or
false, as `JournalData` fills those in itself once the values are checked, and its constructor gives them no default. A
default stays where it says something else (`PageActionMethod::Get`), where a `new` leaves the value out, and for an
empty list or false in a Data that comes in through a command or a request, where the default says the field may be left
out; without it such a field is required. A build whose only value is false or empty writes it
(`OmittedValueValidator`, `php tools/refactor omitted-values --apply`).

A value class built from one enum case or object outside its own class has a magic maker named after that value's
class, `UpdateDraftData::fromDialogDraftStatus()`, and is built as `UpdateDraftData::from(DialogDraftStatus::Refused)`
(`OneValueBuildValidator`, `php tools/refactor one-value-methods --apply`).

A value class built with ten or more values carries `#[Buildable]` and is built through its generated builder:
`AddAccountDialogData::builder()->title('Add an account')->...->build()`, never a keyed array of ten or more values
handed to `::from()`. `php tools/refactor data-builder --apply` writes each one's `<Class>Builder` trait and
`<Class>Building` class in a `Builders` folder beside it; `build()` throws `BuildIncomplete` while a required value is
missing. `BuildableValueValidator` finds such a build, and `php tools/refactor buildable-values data-builder --apply`
marks the class and rewrites the build.

When two value classes declare five or more properties with the same names and types, embed a shared value class. A view named after a model embeds or uses the model's Resource when it repeats most of that Resource and shares at least four properties. A smaller view may declare the few fields it needs.
