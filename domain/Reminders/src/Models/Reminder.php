<?php

declare(strict_types=1);

namespace Domain\Reminders\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Carbon\CarbonImmutable;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Data\ReminderListItemData;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Enums\ReminderStatus;
use Domain\Reminders\Events\ReminderCreated;
use Domain\Reminders\Events\ReminderDeleted;
use Domain\Reminders\Events\ReminderUpdated;
use Domain\Reminders\Exceptions\ReminderRefused;
use Domain\Reminders\Resources\ReminderResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Optional;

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
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('reminders')]
final class Reminder extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'title';

    private const int TITLE_MAX_LENGTH = 400;

    private const string READER_STATUS = 'Status';

    private const string READER_DUE = 'Due';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ReminderStatus::Waiting->value,
    ];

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
        $label = trim($data->title);
        self::assertValidTitle($label);

        $reminder = new self();
        $reminder->actor_id = $actor->getKey();
        $reminder->number = NumberAllocator::of(self::class)->next();
        $reminder->title = $label;
        $reminder->due_at = $data->dueAt;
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
        if (! $data->title instanceof Optional) {
            $this->title = trim($data->title);
            self::assertValidTitle($this->title);
        }

        if (! $data->dueAt instanceof Optional) {
            $this->due_at = $data->dueAt;
        }

        if (! $data->status instanceof Optional) {
            $this->assertCanChangeTo($data->status);
            $this->status = $data->status;
        }

        $this->save();
        $this->raise(new ReminderUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new ReminderDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): ReminderResource
    {
        return ReminderResource::from($this);
    }

    /**
     * The reminder with its status and the time it is due.
     */
    public function toRecordReader(): RecordReaderData
    {
        return RecordReaderData::titled("Reminder {$this->number}")
            ->withSubtitle($this->title)
            ->withField(self::READER_STATUS, $this->status->value)
            ->withField(self::READER_DUE, $this->due_at->toIso8601String());
    }

    /**
     * The reminder as an item of the reminders list.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('reminders.show', $this->id);
        $dueAt = $this->due_at->toIso8601String();
        $state = $this->status->label();

        return ReminderListItemData::from([
            'key' => $this->id,
            'label' => $this->title,
            'href' => $href,
            'dueAt' => $dueAt,
            'state' => $state,
        ]);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of status when the reminder has ended.
     */
    private function assertCanChangeTo(ReminderStatus $status): void
    {
        $this->status->assertCanChangeTo($status, fn () => ReminderRefused::ended($this->number, $status->value));
    }

    /**
     * Refuses a title that is empty or too long.
     */
    private static function assertValidTitle(string $value): void
    {
        RequiredText::assertFits($value, self::TITLE_MAX_LENGTH, ReminderRefused::invalidTitle(...));
    }

    // ----------[ Internals ]----------

    /**
     * Orders the reminders by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }
}
