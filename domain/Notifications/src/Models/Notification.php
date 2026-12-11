<?php

declare(strict_types=1);

namespace Domain\Notifications\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Events\NotificationCreated;
use Domain\Notifications\Events\NotificationDeleted;
use Domain\Notifications\Events\NotificationUpdated;
use Domain\Notifications\Exceptions\NotificationRefused;
use Domain\Notifications\Http\NotificationAction;
use Domain\Notifications\Resources\NotificationResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Optional;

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
 * @method static \App\Engine\Domains\ModelQuery<static> withId(string $id)
 *
 * @mixin \Eloquent
 */
#[Table('notifications')]
final class Notification extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'title';

    private const int TITLE_MAX_LENGTH = 200;

    private const string READER_RECIPIENT = 'For';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => NotificationStatus::Unread->value,
    ];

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
        $label = trim($data->title);
        self::assertValidTitle($label);

        $notification = new self();
        $notification->actor_id = $actor->getKey();
        $notification->number = NumberAllocator::of(self::class)->next();
        $notification->title = $label;
        $notification->text = $data->text;
        $notification->recipient = $data->recipient;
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
        if (! $data->title instanceof Optional) {
            $this->title = trim($data->title);
            self::assertValidTitle($this->title);
        }

        if (! $data->text instanceof Optional) {
            $this->text = $data->text;
        }

        if (! $data->recipient instanceof Optional) {
            $this->recipient = $data->recipient;
        }

        if (! $data->status instanceof Optional) {
            $this->assertMayChangeTo($data->status);
            $this->status = $data->status;
        }

        $this->save();
        $this->raise(new NotificationUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new NotificationDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): NotificationResource
    {
        return NotificationResource::from($this);
    }

    /**
     * The notification with its status, its recipient and its text.
     */
    public function toRecordReader(): RecordReaderData
    {
        $reader = RecordReaderData::titled($this->title)
            ->withMeta("Notification {$this->number}")
            ->withState($this->status->label(), $this->status->tone())
            ->withField(self::READER_RECIPIENT, $this->recipient)
            ->withMarkdownBody($this->text);
        $action = NotificationAction::offeredFor($this->status);

        return $action->addTo($reader, $this->id);
    }

    /**
     * A notification as an item of the notifications list, with its number, title and status.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('notifications.show', $this->id);
        $item = ListPageItemData::of($this->id, $this->title, Icon::Activity, $href)->withLine($this->text);

        return $this->status->markOn($item);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of status when the notification has ended.
     */
    private function assertMayChangeTo(NotificationStatus $status): void
    {
        $this->status->assertMayChangeTo($status, fn () => NotificationRefused::ended($this->number, $status->value));
    }

    /**
     * Refuses a title that is empty or too long.
     */
    private static function assertValidTitle(string $value): void
    {
        RequiredText::assertFits($value, self::TITLE_MAX_LENGTH, NotificationRefused::invalidTitle(...));
    }

    // ----------[ Internals ]----------

    // ----------[ Scopes ]----------

    /**
     * Orders the notifications by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Keeps the notifications addressed to the recipient.
     *
     * @param  Builder<self>  $query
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
     */
    #[Scope]
    protected function unreadFor(Builder $query, string $recipient): void
    {
        $query->where('recipient', $recipient)->where('status', NotificationStatus::Unread);
    }
}
