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
use App\Engine\Options\ClearableOption;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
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
 * @property ClearableOption<string> $occurrence
 * @property ClearableOption<string> $since
 *
 * @method static \App\Engine\Domains\ModelQuery<static> addressedTo(string $recipient)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unread()
 * @method static \App\Engine\Domains\ModelQuery<static> unreadFor(string $recipient)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withOccurrence(string $occurrence)
 *
 * @mixin \Eloquent
 */
#[Table('notifications')]
#[SequenceNumber('number')]
#[FoundAs(Icon::Bell, 'notifications.search.notification')]
#[Searchable('title', 'text')]
#[ReloadSignal(NotificationEvent::class)]
#[WrittenBy]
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
        return [
            'status' => NotificationStatus::class,
            'occurrence' => ClearableOption::class,
            'since' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new notification with the next notification number; the one made before when the recipient was told of the
     * same occurrence.
     */
    public static function create(Actor $actor, CreateNotificationData $data): self
    {
        foreach ($data->occurrence as $occurrence) {
            foreach (self::query()->addressedTo($data->recipient)->withOccurrence($occurrence)->option() as $told) {
                return $told;
            }
        }

        $notification = new self();

        $notification->setActor($actor);
        $notification->fillFromData($data);

        $notification->save();

        $notification->raise(new NotificationCreated($notification->id, $notification->number));

        return $notification;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the notifications by the given values, written together, and raises the update event of each.
     *
     * @param  Actor  $actor
     * @param  UpdateNotificationData  $data
     * @param  list<self>  $notifications
     */
    public static function updateAllWith(Actor $actor, UpdateNotificationData $data, array $notifications): void
    {
        $changes = [];

        foreach ($notifications as $notification) {
            $notification->assertHeldBy($notification->recipient, $actor);

            $notification->fillFromData($data);

            $changes = [...$changes, ...$notification->getDirty()];
        }

        if ($changes !== []) {
            self::query()->whereKey(array_column($notifications, 'id'))->update($changes);
        }

        foreach ($notifications as $notification) {
            $notification->syncOriginal();

            $notification->raise(new NotificationUpdated($notification->id, $notification->number));
        }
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
        )->withLine($this->status->label());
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

    // ----------[ Scopes ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void
    {
        $query->addressedTo($viewer->actorId());
    }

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
     * Keeps the notifications about the occurrence.
     *
     * @param  Builder<self>  $query
     * @param  string  $occurrence
     */
    #[Scope]
    protected function withOccurrence(Builder $query, string $occurrence): void
    {
        $query->where('occurrence', $occurrence);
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
