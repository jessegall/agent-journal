<?php

declare(strict_types=1);

namespace Domain\Notifications\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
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
use Illuminate\Container\Container;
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
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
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
#[SequenceNumber('number')]
#[Searchable('title', 'text')]
#[ReloadSignal(NotificationEvent::class)]
final class Notification extends RootModel implements
    ActionableRecord,
    ListedRecord,
    PrivateRecord,
    ReadableRecord,
    SearchableRecord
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
    protected $attributes = ['status' => NotificationStatus::Unread];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['status' => NotificationStatus::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A new notification with the next notification number.
     */
    public static function create(Actor $actor, CreateNotificationData $data): self
    {
        $notification = new self();

        $notification->setActor($actor);
        $notification->fillFromData($data);

        $notification->save();

        $notification->raise(new NotificationCreated($notification->id, $notification->number));

        return $notification;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the notification by the given values and raises its update event.
     */
    public function updateWith(Actor $actor, UpdateNotificationData $data): void
    {
        $this->assertHeldBy($this->recipient, $actor);

        $this->fillFromData($data, fn (mixed $value) => $this->status->assertGiven($value, $this->endedRefusalOf(...)));
        $this->save();
        $this->raise(new NotificationUpdated($this->id, $this->number));
    }

    /**
     * Deletes the notification out of the actor's mailbox.
     */
    public function deleteFor(Actor $actor): void
    {
        $this->assertHeldBy($this->recipient, $actor);

        $this->delete();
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void
    {
        $query->addressedTo($viewer->actorId());
    }

    // ----------[ Getters ]----------

    /**
     * The notifications of the signed-in actor's own mailbox.
     *
     * @return ModelQuery<static>
     */
    #[Override]
    public static function offeredQuery(): ModelQuery
    {
        $current = Container::getInstance()->make(CurrentActor::class);

        return self::query()->addressedTo($current->actor()->actorId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of(
            $this,
            'notifications.show',
            "#{$this->number} {$this->title}",
        )->withLine($this->status->value);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): NotificationResource
    {
        return NotificationResource::from($this);
    }

    /**
     * The notification with its status and its text.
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

    /**
     * The notification's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return NotificationActionsData::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The model's refusal of a move to the status after it ended.
     */
    private function endedRefusalOf(NotificationStatus $next): NotificationRefused
    {
        return NotificationRefused::ended($this->number, $next->value);
    }

    // ----------[ Scopes ]----------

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
        $query->unread()->addressedTo($recipient);
    }
}
