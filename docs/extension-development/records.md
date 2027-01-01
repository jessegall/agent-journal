# Records and tables

The files here name texts such as `box_labels.status.open`. Add each to `lang/en/box_labels.php`.

A record is what your extension keeps, such as one label. It has a table, a model, and a few small classes around them.
This page goes on with the labels of [Your first extension](first-extension.md) and gives them a number, a note and a
status.

## The table

**Every table, sequence and index of your extension begins with its name.** The name is that of your package after the
slash, with underscores for dashes: `acme/box-labels` gives `box_labels`. A table is called `box_labels` or
`box_labels_…`, in small letters, digits and underscores.

An install from a link runs your migrations on a copy of the database and refuses anything else they make or change:

- a table, sequence or index with another name;
- a column, constraint, trigger, function, view, type or default outside your own tables;
- an extension of Postgres, or a database user;
- **a foreign key to a table of the journal.** Keep the id in a column, without a foreign key. A foreign key between
  two tables of your own is fine.

[`extension:check`](testing.md#check-one-extension) says the same right away, with the migration file and the line:

```text
refused	index public.labels_by_name in database/migrations/2027_02_01_100000_create_box_labels_table.php:15
```

A name that a table of the journal already begins with is refused, and so are two extensions of which one name begins
the other, such as `box` and `box-labels`.

**`database/migrations/2027_02_01_100000_create_box_labels_table.php`**

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A label for a box.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('box_labels', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->string('title', 200);
            $table->timestampsTz();
        });
    }
};
```

- The id is a ULID, and `id` is its name. The base model makes it.
- `actor_id` says whose record it is: a user or an agent. Both are actors, with one kind of id.
- Times are `timestampsTz`, with their time zone.
- Do you point to a record of another domain? Keep its id in a column of 64 characters, without a foreign key. The other
  domain may be switched off, or gone.
- Leave out `down()`. The journal never goes back.

Your migrations run together with those of the journal, in the order of the dates in their names.

**Never change a migration that ran on somebody else's journal.** That journal skips it, and misses your change. Add a
new one:

**`database/migrations/2027_02_02_100000_add_number_note_and_status_to_box_labels.php`**

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives each label a number of its own, a note and a status.
     */
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE box_labels_number_seq START WITH 1');

        Schema::table('box_labels', function (Blueprint $table): void {
            $table->unsignedBigInteger('number')->default(DB::raw("nextval('box_labels_number_seq')"))->unique();
            $table->string('note', 2000)->nullable();
            $table->string('status', 16)->default('open');
        });

        DB::statement('ALTER SEQUENCE box_labels_number_seq OWNED BY box_labels.number');
    }
};
```

The number comes from a sequence of Postgres. Its name is always the table, the column and `_seq`.

## The model

**`src/Models/BoxLabel.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\BoxLabels\Data\BoxLabelActionsData;
use Domain\BoxLabels\Data\BoxLabelListItemData;
use Domain\BoxLabels\Data\BoxLabelReaderData;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\BoxLabels\Data\UpdateBoxLabelData;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Domain\BoxLabels\Events\BoxLabelCreated;
use Domain\BoxLabels\Events\BoxLabelDeleted;
use Domain\BoxLabels\Events\BoxLabelEvent;
use Domain\BoxLabels\Events\BoxLabelUpdated;
use Domain\BoxLabels\Exceptions\BoxLabelRefused;
use Domain\BoxLabels\Resources\BoxLabelResource;
use Domain\Comments\Attributes\TakesComments;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A label for a box.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property ClearableOption<string> $note
 * @property BoxLabelStatus $status
 *
 * @method static \App\Engine\Domains\ModelQuery<static> withStatuses(BoxLabelStatus ...$statuses)
 */
#[Table('box_labels')]
#[SequenceNumber('number')]
#[Searchable('title', 'note')]
#[TakesComments]
#[ReloadSignal(BoxLabelEvent::class)]
final class BoxLabel extends RootModel implements
    ActionableRecord,
    AddressedRecord,
    ListedRecord,
    ReadableRecord,
    SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;

    /**
     * What a new label starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => BoxLabelStatus::Open];

    #[Override]
    protected function casts(): array
    {
        return [
            'note' => ClearableOption::class,
            'status' => BoxLabelStatus::class,
        ];
    }

    /**
     * Creates a label of the actor, with the next number.
     */
    public static function create(Actor $actor, CreateBoxLabelData $data): self
    {
        $label = new self();

        $label->setActor($actor);
        $label->fillFromData($data);
        $label->save();
        $label->raise(new BoxLabelCreated($label->id, $label->actor_id));

        return $label;
    }

    /**
     * Changes what the data gives, unless the box is gone.
     */
    public function updateWith(UpdateBoxLabelData $data): void
    {
        $this->assertStillHere();

        $this->fillFromData($data);
        $this->save();
        $this->raise(new BoxLabelUpdated($this->id, $this->actor_id));
    }

    /**
     * Refuses a change to the label of a box that is gone.
     */
    private function assertStillHere(): void
    {
        if ($this->status->isEnded()) {
            throw BoxLabelRefused::gone($this->number);
        }
    }

    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new BoxLabelDeleted($this->id));

        return $deleted;
    }

    #[Override]
    public function asResource(): BoxLabelResource
    {
        return BoxLabelResource::from($this);
    }

    #[Override]
    public function toListItem(): ListPageItemData
    {
        return BoxLabelListItemData::from($this);
    }

    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return BoxLabelReaderData::from($this);
    }

    #[Override]
    public function recordActions(): RecordActionsData
    {
        return BoxLabelActionsData::from($this);
    }

    #[Override]
    public function address(): string
    {
        return route('box-labels.show', $this->id);
    }

    #[Override]
    public function openLabel(): string
    {
        return __('box_labels.open');
    }

    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'box-labels.show', "#{$this->number} {$this->title}")
            ->withLine($this->status->label());
    }

    /**
     * Keeps the labels that were last changed before the time.
     *
     * @param  Builder<self>  $query
     * @param  Carbon  $time
     */
    #[Scope]
    protected function changedBefore(Builder $query, Carbon $time): void
    {
        $query->where('updated_at', '<', $time);
    }

    /**
     * Keeps the labels with one of the statuses.
     *
     * @param  Builder<self>  $query
     * @param  BoxLabelStatus  ...$statuses
     */
    #[Scope]
    protected function withStatuses(Builder $query, BoxLabelStatus ...$statuses): void
    {
        $query->whereIn('status', $statuses);
    }
}
```

The model names classes that [Commands and events](commands-and-events.md) and [Pages](pages.md) show: the data of a
change, the events, the reader and the actions. Add those before you load a page. `#[TakesComments]` also needs Comments
under `optional:` in `dependencies()`; leave the line out if you do not want comments.

What you see here:

- It extends `App\Engine\Domains\RootModel`: a record that stands on its own.
- **Only the model writes.** Nobody else calls `save()`. A method with a clear name does one change, checks its own rules,
  saves, and raises one event.
- `fillFromData()` sets each value the data holds on the column with the same name: `boxId` goes to `box_id`. What was
  left out stays as it is. A value that belongs in no column of this model gets
  [`#[ChildValue]`](../../app/Engine/Domains/Attributes/ChildValue.php) in the data, or the journal looks for its column.
- **A column that may be empty is an `Option`.** Give it the cast `ClearableOption`, and write `->nullable()` in the
  migration. `$label->note->getOrElse('')` reads it, and `$label->note->clear()` empties it.
- `raise()` says what happened. The others hear it after the change is saved: see
  [Commands and events](commands-and-events.md).
- `BelongsToOneActor` gives `setActor()` and the scopes `forActor()`, `forActorId()` and `forActorIds()`.
- **`MatchesNumber` belongs to a numbered record.** Without it the tool that lists labels fails when asked for one.
- **A check that refuses stands in a method that begins with `assert`.**
- **Nobody types the lines `@property` and `@method`.** `composer extension:generate` writes them, from your tables and
  your scopes: see [Let the journal write it](journal-writes.md).

## A status

An enum holds the words and the looks of each status, so no page has to know them.

**`src/Enums/BoxLabelStatus.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Enums\IconStatus;

/**
 * Where a label stands. A box that is gone ends it.
 */
enum BoxLabelStatus: string
{
    use ComparesSelf;
    use StaysEnded;

    case Open = 'open';
    case Printed = 'printed';
    case Gone = 'gone';

    /**
     * The word users read.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => __('box_labels.status.open'),
            self::Printed => __('box_labels.status.printed'),
            self::Gone => __('box_labels.status.gone'),
        };
    }

    /**
     * How the icon of the label looks.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Open => IconStatus::Open,
            self::Printed => IconStatus::Done,
            self::Gone => IconStatus::Cancelled,
        };
    }

    /**
     * Whether nothing can change any more.
     */
    public function isEnded(): bool
    {
        return $this === self::Gone;
    }
}
```

`ComparesSelf` lets you write `$status->is(BoxLabelStatus::Open)`, `isNot()` and `isOneOf()`.

## Say no

A change that is not allowed throws a refusal. A user reads its text as a message on the page; an agent gets it as the
answer of its tool. So write what is wrong in a way both can use.

**`src/Exceptions/BoxLabelRefused.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a label is refused.
 */
final class BoxLabelRefused extends DomainRefusal
{
    /**
     * The box is gone, so its label stays as it is.
     */
    public static function gone(int $number): self
    {
        return new self('box_label.gone', __('box_labels.refused.gone', ['number' => $number]));
    }
}
```

The first value is a name for the refusal that never changes, for code that looks for it. The second is what people read.

## How others see it

`asResource()` gives the record as others may see it: other domains, the browser and tools. Only the model makes it.

**`src/Resources/BoxLabelResource.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A label as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class BoxLabelResource extends JournalResource implements ActionNotice, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $note
     * @param  BoxLabelStatus  $status
     * @param  Carbon  $createdAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly Option $note,
        public readonly BoxLabelStatus $status,
        public readonly Carbon $createdAt,
    ) {}

    #[Override]
    public function createdNotice(): string
    {
        return __('box_labels.notice.created', ['number' => $this->number]);
    }

    #[Override]
    public function actionNotice(): string
    {
        return __('box_labels.notice.changed', ['number' => $this->number, 'status' => $this->status->label()]);
    }
}
```

`CreatedNotice` and `ActionNotice` are the short messages a user reads after an action.

- **The values are the columns of the model, and nothing else.** `composer extension:generate` writes them and takes out
  what the model does not have. A page or a tool that shows more adds it itself: see
  [More than the record has](agents.md#more-than-the-record-has).
- **Hand on the resource, not the model.** An enum, a class in `Support` and other domains take the resource, or a data
  class that is made from the model, such as `BoxLabelReaderData` in [Pages](pages.md#a-page-about-one-record).

## What your record can do

Each of these is an interface or an attribute on the model. Take only what you need.

| You want | On the model | You also need |
|---|---|---|
| a row in a list | `ListedRecord` with `toListItem()` | |
| a page about one record | `ReadableRecord` with `toRecordReader()` | [Pages](pages.md) |
| Edit, Delete and other steps | `ActionableRecord` with `recordActions()` | [Pages](pages.md) |
| a link to it from anywhere | `AddressedRecord` with `address()` and `openLabel()` | its type in `models` |
| found by the search of the journal | `SearchableRecord` with `searchHit()`, and `#[Searchable('title')]` | its type in `models` |
| comments | `#[TakesComments]` | Comments as an optional domain |
| a number | `#[SequenceNumber('number')]` | the sequence in the migration |
| linked when somebody writes "label 12" | `#[Mentionable(['label'], ['number' => ColumnMatch::Number])]` | its type in `models` |
| open pages that follow each change | `#[ReloadSignal(BoxLabelEvent::class)]` | an interface your events share |

## Who may see it

A signed-in user can see every label: that is what happens when you say nothing. The model decides which records the
person who asks can reach. Override one or both:

```php
/**
 * The labels another part of the journal may open: only those of the actor who asks.
 *
 * @return ModelQuery<static>
 */
#[Override]
public static function offeredQuery(): ModelQuery
{
    $current = Container::getInstance()->make(CurrentActor::class);

    return self::query()->forActor($current->actor());
}

/**
 * The labels the actor who asks may change: only their own.
 *
 * @return ModelQuery<static>
 */
#[Override]
public static function reachableQuery(): ModelQuery
{
    return self::offeredQuery();
}
```

- `offeredQuery()` holds for links, the search and references in a text.
- `reachableQuery()` holds for commands. A record that is not in it counts as "not found", so nobody learns that it exists.
- **Your own lists and pages read what you ask.** Use `BoxLabel::offeredQuery()` there too, in place of `query()`.

## Who may change it

A policy decides who may change or delete a record. For one that belongs to an actor, this is all of it:

**`src/Policies/BoxLabelPolicy.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Policies;

use App\Authorization\OwnedRecordPolicy;

/**
 * A label belongs to the actor that made it.
 */
final readonly class BoxLabelPolicy extends OwnedRecordPolicy {}
```

The journal finds it by its name and its folder. Every user may then change and delete a label, and so may the agent that
made it and the agents above that one. An agent below it may change it, and never deletes it. Any other agent is refused,
and reads whose label it is.

Name it on each command that changes the record, and on a tool that reads what not everybody may see:
`#[Policy(BoxLabel::class, Authorize::Update)]`. Do you want other rules? Override `view()`, `update()` or `delete()`.

## Records inside a record

Some things only exist as a part of another record, such as the lines on one label. That is a child, and the label is its
root.

**`src/Models/LabelLine.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Models;

use App\Engine\Domains\ChildModel;
use Domain\BoxLabels\Data\LabelLineData;
use Domain\BoxLabels\Resources\LabelLineResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * One line of text on a label.
 *
 * @property string $id
 * @property string $label_id
 * @property string $text
 * @property-read BoxLabel $root
 */
#[Table('box_labels_lines')]
final class LabelLine extends ChildModel
{
    /**
     * Creates a line of the label. Made only by its label.
     */
    public static function create(BoxLabel $label, LabelLineData $data): self
    {
        $line = new self();

        $line->setBoxLabel($label);
        $line->fillFromData($data);
        $line->save();

        return $line;
    }

    /**
     * Changes what the line says.
     */
    public function updateWith(LabelLineData $data): void
    {
        $this->fillFromData($data);
        $this->save();
    }

    /**
     * @return BelongsTo<BoxLabel, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(BoxLabel::class, 'label_id');
    }

    #[Override]
    public function asResource(): LabelLineResource
    {
        return LabelLineResource::from($this);
    }
}
```

Its table comes in a migration of its own, and its data says what a line holds:

**`database/migrations/2027_02_03_100000_create_box_labels_lines_table.php`**

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A line of a label.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('box_labels_lines', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('label_id')->index()->constrained('box_labels')->cascadeOnDelete();
            $table->string('text', 200);
            $table->timestampsTz();
        });
    }
};
```

**`src/Data/LabelLineData.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a line of a label says.
 */
final class LabelLineData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $text,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $text): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
```

The label has the other side, and makes its lines itself:

**`src/Models/BoxLabel.php`**, a part

```php
/**
 * Adds a line to the label.
 */
public function addLine(LabelLineData $data): LabelLine
{
    $line = $this->createLine($data);

    $this->raise(new LabelLineAdded($this->id, $this->actor_id));

    return $line;
}

/**
 * The lines of the label.
 *
 * @return HasMany<LabelLine, $this>
 */
public function lines(): HasMany
{
    return $this->hasMany(LabelLine::class, 'label_id');
}
```

- `ChildModel` stands in `App\Engine\Domains`.
- The child has a table of its own, here `box_labels_lines`, and a data class of its own.
- **You read a child through its root, in a test too.** `LabelLine::query()` and `all()` are refused. Use `$label->lines()`,
  or what the journal writes for it: `$label->getLine($id)`, `hasLine($id)`, `allLines()`, `countLines()`.
- **`createLine()`, `setBoxLabel()` and the two traits are written for you** by `composer extension:generate`, which also
  adds the `use` lines. Do not write them yourself: the command loads your models, and stops at a trait that is not
  there. For the same reason, first make an empty resource for a new model,
  `final class LabelLineResource extends JournalResource {}` in `src/Resources`; the command fills it. Run your migrations
  before it, and run it again when you change what `create()` of the child takes, or every label that makes a line fails
  with a `TypeError`.
- **The event is that of the label**, as open pages follow the label. It says what happened, and extends the updated one:

**`src/Events/LabelLineAdded.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Events;

/**
 * A line was added to a label.
 */
final readonly class LabelLineAdded extends BoxLabelUpdated {}
```


A command names both, the root first. The journal finds the line under its label, so a line of another label is not found:

```php
public function __construct(
    #[Target(BoxLabel::class)]
    public string $labelId,
    #[Child(LabelLine::class)]
    public string $lineId,
    public LabelLineData $data,
) {}
```

Its handler takes `LabelLine $line`. A button or a form gives the label as the record, and the line by its name:

```php
ReaderActionAddress::of(UpdateLabelLineCommand::class, $label->id, ['line' => $line->id]);
```

## A table that grows by itself

**Every model says whether its rows stay.** For one that keeps all of them, write its name and the reason in your
`composer.json`: `"extra": {"journal": {"retained-models": {"BoxLabel": "A label is what a user wrote."}}}`.

Lines that come in all day, without a user who asks for each, must not fill the disk. Keep the newest rows only:

1. Let the model implement `App\Engine\Pruning\Contracts\Prunable`. Its `prunable()` gives the rows that may go, the
   newest first. Leave out what something still needs.
2. Put `#[KeepsNewest('box_labels.kept')]` above the model, with the key of the [setting](settings.md) that holds how many
   you keep.
3. Name the model in `extensions`.

The journal then deletes the rest every five minutes.
