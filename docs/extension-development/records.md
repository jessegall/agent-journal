# Records and tables

A record is what your extension keeps, such as one label. It has a table, a model, and a few small classes around them.
This page goes on with the labels of [Your first extension](first-extension.md) and gives them a number, a note and a
status.

## The table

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
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\BoxLabels\Data\BoxLabelActionsData;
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
use Override;

/**
 * A label for a box.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property string|null $note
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

    /**
     * What a new label starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => BoxLabelStatus::Open];

    #[Override]
    protected function casts(): array
    {
        return ['status' => BoxLabelStatus::class];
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
        $label->raise(new BoxLabelCreated($label->id));

        return $label;
    }

    /**
     * Changes what the data gives, unless the box is gone.
     */
    public function updateWith(UpdateBoxLabelData $data): void
    {
        if ($this->status->isEnded()) {
            throw BoxLabelRefused::gone($this->number);
        }

        $this->fillFromData($data);
        $this->save();
        $this->raise(new BoxLabelUpdated($this->id));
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
        return ListPageItemData::atRoute($this->id, $this->title, Icon::Lines, 'box-labels.show')
            ->withLine(__('box_labels.line', ['number' => $this->number, 'status' => $this->status->label()]))
            ->withIconStatus($this->status->iconStatus(), $this->status->label());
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
     * Keeps the labels with one of the statuses.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStatuses(Builder $query, BoxLabelStatus ...$statuses): void
    {
        $query->whereIn('status', $statuses);
    }
}
```

What you see here:

- It extends `App\Engine\Domains\RootModel`: a record that stands on its own.
- **Only the model writes.** Nobody else calls `save()`. A method with a clear name does one change, checks its own rules,
  saves, and raises one event.
- `fillFromData()` sets each value the data holds on the column with the same name: `boxId` goes to `box_id`. What was
  left out stays as it is.
- `raise()` says what happened. The others hear it after the change is saved: see
  [Commands and events](commands-and-events.md).
- `BelongsToOneActor` gives `setActor()` and the scopes `forActor()` and `forActorId()`.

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
     * The word people read.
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
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string|null $note,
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

## Records inside a record

Some things only exist as a part of another record, such as the lines on one label. Extend
`App\Engine\Domains\ChildModel`, and say what they belong to in `root()`. A child is never read on its own: `query()` and
`all()` are refused, and you go through the relation of its root. Read `domain/Questions/src/Models` or
`domain/Comments/src/Models` for an example.

## A table that grows by itself

Lines that come in all day, without a user who asks for each, must not fill the disk. Keep the newest rows only:

1. Let the model implement `App\Engine\Pruning\Contracts\Prunable`. Its `prunable()` gives the rows that may go, the
   newest first. Leave out what something still needs.
2. Put `#[KeepsNewest('box_labels.kept')]` above the model, with the key of the [setting](settings.md) that holds how many
   you keep.
3. Name the model in `extensions`.

The journal then deletes the rest every five minutes.
