<?php

declare(strict_types=1);

namespace Domain\Notifications\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\NumberedRecord;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Data\NotificationActionsData;
use Domain\Notifications\Data\NotificationListItemData;
use Domain\Notifications\Data\NotificationReaderData;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Events\NotificationCreated;
use Domain\Notifications\Events\NotificationDeleted;
use Domain\Notifications\Events\NotificationEvent;
use Domain\Notifications\Events\NotificationUpdated;
use Domain\Notifications\Exceptions\NotificationRefused;
use Domain\Notifications\Resources\NotificationResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A notice for one actor: what happened, in a title and a line, until they have read it. The root of the Notifications domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property string $text
 * @property string $recipient
 * @property NotificationStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> addressedTo(string $recipient)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unread()
 * @method static \App\Engine\Domains\ModelQuery<static> unreadFor(string $recipient)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('notifications')]
final class Notification extends RootModel implements ActionableRecord, ListedRecord, NumberedRecord, ReadableRecord
{
    use MatchesNumber;
    use MatchesWords;

    protected const string WORDS_COLUMN = 'title';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => NotificationStatus::Unread->value,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => NotificationStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new notification with the next notification number.
     */
    public static function create(Actor $actor, CreateNotificationData $data): self
    {
        $notification = new self();

        $notification->fillFromData($data);

        $notification->actor_id = $actor->getKey();
        $notification->number = NumberAllocator::of(self::class)->next();

        $notification->save();

        $notification->raise(new NotificationCreated($notification->id, $notification->number));

        return $notification;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the notification by the given values and raises its update event.
     */
    public function updateWith(UpdateNotificationData $data): void
    {
        $this->fillFromData($data, $this->assertCanSet(...));
        $this->save();
        $this->raise(new NotificationUpdated($this->id, $this->number));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new NotificationDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): NotificationResource
    {
        return NotificationResource::from($this);
    }

    /**
     * The notification with its status, its recipient and its text.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return NotificationReaderData::from($this);
    }

    /**
     * A notification as an item of the notifications list, with its number, title and status.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return NotificationListItemData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a given status the notification cannot change to; any other value is free.
     */
    private function assertCanSet(mixed $value): void
    {
        if ($value instanceof NotificationStatus) {
            $this->assertCanChangeTo($value);
        }
    }

    /**
     * Refuses a change of status when the notification has ended.
     */
    private function assertCanChangeTo(NotificationStatus $status): void
    {
        $this->status->assertCanChangeTo($status, fn () => NotificationRefused::ended($this->number, $status->value));
    }

    // ----------[ Internals ]----------

    /**
     * Keeps the notifications addressed to the recipient.
     *
     * @param  Builder<self>  $query
     * @param  string  $recipient
     */
    #[Scope]
    protected function addressedTo(Builder $query, string $recipient): void
    {
        $query->where('recipient', $recipient);
    }

    // ----------[ Queries ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            NotificationEvent::class,
        ];
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the notifications not read yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->where('status', NotificationStatus::Unread);
    }

    /**
     * Keeps the notifications for the actor that are still unread.
     *
     * @param  Builder<self>  $query
     * @param  string  $recipient
     */
    #[Scope]
    protected function unreadFor(Builder $query, string $recipient): void
    {
        $query->where('recipient', $recipient)->where('status', NotificationStatus::Unread);
    }

    /**
     * The notification's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return NotificationActionsData::from($this);
    }
}
