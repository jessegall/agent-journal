<?php

declare(strict_types=1);

namespace Domain\Reminders\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Data\ReminderActionsData;
use Domain\Reminders\Data\ReminderListItemData;
use Domain\Reminders\Data\ReminderReaderData;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Enums\ReminderStatus;
use Domain\Reminders\Events\ReminderCreated;
use Domain\Reminders\Events\ReminderDeleted;
use Domain\Reminders\Events\ReminderEvent;
use Domain\Reminders\Events\ReminderUpdated;
use Domain\Reminders\Exceptions\ReminderRefused;
use Domain\Reminders\Resources\ReminderResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * Something to do at a time: a title and when it is due. The root of the Reminders domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property CarbonImmutable $due_at
 * @property ReminderStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatuses(\Domain\Reminders\Enums\ReminderStatus $statuses)
 *
 * @mixin \Eloquent
 */
#[Table('reminders')]
#[Searchable('title')]
#[SequenceNumber('number')]
#[ReloadSignal(ReminderEvent::class)]
#[Mentionable(['reminder'], [
    'number' => ColumnMatch::Number,
    'title' => ColumnMatch::CloseText,
])]
final class Reminder extends RootModel implements ActionableRecord, ListedRecord, ReadableRecord, SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'title';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => ReminderStatus::Waiting];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => ReminderStatus::class,
            'due_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new reminder with the next reminder number.
     */
    public static function create(Actor $actor, CreateReminderData $data): self
    {
        $reminder = new self();

        $reminder->setActor($actor);
        $reminder->fillFromData($data);

        $reminder->save();

        $reminder->raise(new ReminderCreated($reminder->id, $reminder->number));

        return $reminder;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the reminder by the given values and raises its update event.
     */
    public function updateWith(UpdateReminderData $data): void
    {
        $this->fillFromData($data, fn (mixed $value) => $this->status->assertGiven($value, $this->endedRefusalOf(...)));
        $this->save();
        $this->raise(new ReminderUpdated($this->id, $this->number));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new ReminderDeleted($this->id, $this->number));

        return $deleted;
    }

    /**
     * Ends the reminder as its time has come; whether it still waited and is due now, so one snoozed meanwhile waits on.
     */
    public function fire(): bool
    {
        if ($this->status->isEnded() || $this->due_at->isFuture()) {
            return false;
        }

        $this->status = ReminderStatus::Done;

        $this->save();

        $this->raise(new ReminderUpdated($this->id, $this->number));

        return true;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of(
            $this,
            'reminders.show',
            "#{$this->number} {$this->title}",
        )->withLine($this->status->value);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ReminderResource
    {
        return ReminderResource::from($this);
    }

    /**
     * The reminder with its status and the time it is due.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return ReminderReaderData::from($this);
    }

    /**
     * The reminder as an item of the reminders list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ReminderListItemData::from($this);
    }

    /**
     * The reminder's actions: deleting it.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ReminderActionsData::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The model's refusal of a move to the status after it ended.
     */
    private function endedRefusalOf(ReminderStatus $next): ReminderRefused
    {
        return ReminderRefused::ended($this->number, $next->value);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the reminders to those of the statuses.
     *
     * @param  Builder<self>  $query
     * @param  ReminderStatus  ...$statuses
     */
    #[Scope]
    protected function withStatuses(Builder $query, ReminderStatus ...$statuses): void
    {
        $query->whereIn('status', $statuses);
    }

    /**
     * Limits the query to the waiting reminders whose time has come.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function due(Builder $query, CarbonInterface $time): void
    {
        $query->withStatuses(ReminderStatus::Waiting)->where('due_at', '<=', $time);
    }
}
