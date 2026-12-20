# Values

## Data, Dto or Resource

The place its values go to decides the base of a value class. All extend the journal's own: `JournalData`, `JournalDto`, `JournalResource`.

- **Data**: its values leave the server, or are stored and read back. A page, a tool result, a cast column, a queued job, an event and
  the saved values of a state, with everything inside them.
- **Resource**: the Data that stands for a model. Only the model makes it, with `asResource()`. It is never stored. Its shape is
  generated: `php tools/refactor resource-shapes --apply`.
- **Dto**: its values never leave the server and are never stored. It is named for what it is, never `...Data`, except the values of a
  command or of a change of a model.

Each stands in its subject's `Data`, `Dto` or `Resources` folder. A Dto has readonly properties; a Data has them only in its constructor.

## Making one

- A Data and a Resource are made with `::from([...])`, or with their own `new(...)`. A Dto is made with `new`. One made from one value has
  a maker named after it: `UpdateDraftData::fromDialogDraftStatus()`, called as `UpdateDraftData::from(DialogDraftStatus::Refused)`.
- Say only what is there: leave out what is none, empty or false.
- With ten or more values it carries `#[Buildable]` and is made through its generated builder.
- The class checks and cleans its own values: validation attributes in one list, casts and `#[Trimmed]` outside it.
- Two value classes with five or more of the same properties share one.
- Two values of one class are compared by asking one of them, `equals()`, never by comparing a part of both.

## What may be missing

- Nothing of ours is null: no parameter, property, result or column. A value that may be missing is an `Option`, also a text,
  which is never blank. Only the contents of a file may be empty.
- No type is a value or `None`. The caller decides what stands in: `->getOrElse(...)` where it unpacks.
- A yes or no is never an `Option`. A third answer makes it an enum.
- `Option::fromValue($value)` when the value itself may be empty, `Option::when($condition, $value)` when something else decides, and
  `->option()` for a query that may find nothing.
- An `Option` parameter stands last and defaults to `new None()`. When every caller fills it, it is the plain value.
- A column and a `::from()` take the plain value; the cast makes the `Option`.
- What a vendor gives becomes an `Option` where it comes in. An optional setting comes through `#[ConfigOption('<key>')]`.

## Enums

- A fixed set of values is an enum, in code, in an event and in a column. It is compared with `is`, `isNot`, `isOneOf` and
  `isNotOneOf` of `ComparesSelf`.
- Three or more answers that each pick a label or a colour are one enum with a `match`.
