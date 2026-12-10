<?php

declare(strict_types=1);

namespace Domain\Notifications\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Events\NotificationCreated;
use Domain\Notifications\Events\NotificationDeleted;
use Domain\Notifications\Events\NotificationUpdated;
use Domain\Notifications\Exceptions\NotificationRefused;
use Domain\Notifications\Resources\NotificationResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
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
 */
#[Table('notifications')]
final class Notification extends RootModel
{
    private const int TITLE_MAX_LENGTH = 200;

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
        $notification->number = self::nextNumber();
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
            $this->assertMayMoveTo($data->status);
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of status when the notification has ended.
     */
    private function assertMayMoveTo(NotificationStatus $status): void
    {
        if ($this->status->isEnded() && $status !== $this->status) {
            throw NotificationRefused::ended($this->number, $status->value);
        }
    }

    /**
     * Refuses a title that is empty or too long.
     */
    private static function assertValidTitle(string $value): void
    {
        if ($value === '' || mb_strlen($value) > self::TITLE_MAX_LENGTH) {
            throw NotificationRefused::invalidTitle($value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The next value of the notification sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('notifications_number_seq') as number");

        return (int) $next->number;
    }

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
     * Keeps the notifications whose title holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('title', '%'.$words.'%');
    }
}
