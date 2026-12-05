<?php

declare(strict_types=1);

namespace App\Notifications\Models;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Messages\Events\NotificationsChanged;
use App\Notifications\Events\NotificationsMarkAllAdvanced;
use App\Notifications\Events\NotificationsMarkAllFinished;
use App\Notifications\Events\NotificationsMarkAllStarted;
use App\Notifications\Resources\NotificationScopeResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $scope_key
 * @property string $recipient_type
 * @property string $recipient_id
 * @property int $next_sequence
 * @property int $mutation_version
 * @property int $unread_count
 * @property int|null $mark_all_through
 * @property int $mark_all_after
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('notification_scopes')]
final class NotificationScope extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    private const int PENDING_MARK_ALL_LIMIT = 100;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'next_sequence' => 'integer',
            'mutation_version' => 'integer',
            'unread_count' => 'integer',
            'mark_all_through' => 'integer',
            'mark_all_after' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The recipient's empty scope, inserted unless it already has one; read it with lockedFor afterwards.
     */
    public static function create(string $key, ActorReference $recipient): self
    {
        $scope = new self();
        $scope->prepare($key, $recipient);
        $scope->insertIfAbsent();

        return $scope;
    }

    // ----------[ Mutations ]----------

    /**
     * A new unread receipt took the next sequence.
     */
    public function addReceipt(): void
    {
        $this->next_sequence++;
        $this->unread_count++;
        $this->mutation_version++;
        $this->saveAndAssert();
        $this->raise(new NotificationsChanged($this->id));
    }

    /**
     * A receipt became unread and visible again.
     */
    public function addUnread(): void
    {
        $this->changeUnread(1);
    }

    /**
     * An unread visible receipt was read or hidden.
     */
    public function removeUnread(): void
    {
        $this->changeUnread(-1);
    }

    /**
     * A Mark all up to the watermark starts, or resumes from where an interrupted one reached; a higher watermark
     * widens it, and a lower one never narrows it.
     */
    public function beginMarkAll(int $through): void
    {
        if ($this->mark_all_through !== null && $this->mark_all_through >= $through) {
            return;
        }

        $this->mark_all_through = $through;
        $this->saveAndAssert();
        $this->raise(new NotificationsMarkAllStarted($this->id, $through));
    }

    /**
     * The Mark all under way reached this sequence; an interrupted run resumes after it.
     */
    public function advanceMarkAll(int $sequence): void
    {
        $this->mark_all_after = $sequence;
        $this->saveAndAssert();
        $this->raise(new NotificationsMarkAllAdvanced($this->id, $sequence));
    }

    /**
     * Marking every notification read is done, so nothing waits to be marked.
     */
    public function finishMarkAll(): void
    {
        $this->mark_all_through = null;
        $this->mark_all_after = 0;
        $this->saveAndAssert();
        $this->raise(new NotificationsMarkAllFinished($this->id));
    }

    /**
     * A receipt changed without changing the unread count.
     */
    public function recordChange(): void
    {
        $this->mutation_version++;
        $this->saveAndAssert();
        $this->raise(new NotificationsChanged($this->id));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): NotificationScopeResource
    {
        return NotificationScopeResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Moves the unread count by the change and announces the new version of the scope.
     */
    private function changeUnread(int $change): void
    {
        $this->unread_count += $change;
        $this->mutation_version++;
        $this->saveAndAssert();
        $this->raise(new NotificationsChanged($this->id));
    }

    private function prepare(string $key, ActorReference $recipient): void
    {
        $this->scope_key = $key;
        $this->recipient_type = $recipient->type;
        $this->recipient_id = $recipient->id;
        $this->next_sequence = 1;
        $this->mutation_version = 0;
        $this->unread_count = 0;

        $this->id = $this->newUniqueId();
    }

    // ----------[ Queries ]----------

    /**
     * The recipient's scope, when it has ever received a notification.
     *
     * @return Option<self>
     */
    public static function findFor(string $key, ActorReference $recipient): Option
    {
        $notificationScope = self::query()->ofRecipient($key, $recipient)->first();

        return Option::fromValue($notificationScope);
    }

    /**
     * The user a scope belongs to, when its recipient is a user; an agent's scope has no browser to notify.
     *
     * @return Option<string>
     */
    public static function resolveUserOf(string $id): Option
    {
        $scope = self::query()->whereKey($id)->ofUsers()->first();

        return Option::fromValue($scope?->recipient_id);
    }

    /**
     * The recipient's scope under its row lock, for a change of its receipts or its count.
     */
    public static function findLockedFor(string $key, ActorReference $recipient): self
    {
        return self::query()->ofRecipient($key, $recipient)->lockForUpdate()->firstOrFail();
    }

    /**
     * @return list<string>
     */
    public static function resolvePendingMarkAllIds(): array
    {
        $ids = self::query()->pendingMarkAll()
            ->limit(self::PENDING_MARK_ALL_LIMIT)
            ->pluck('id');

        return array_values($ids->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pendingMarkAll(Builder $query): void
    {
        $query->whereNotNull('mark_all_through')->orderBy('updated_at')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRecipient(Builder $query, string $key, ActorReference $recipient): void
    {
        $query->where('scope_key', $key)
            ->where('recipient_type', $recipient->type)
            ->where('recipient_id', $recipient->id);
    }

    /**
     * The scopes whose recipient is a user.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofUsers(Builder $query): void
    {
        $query->where('recipient_type', User::storedType());
    }
}
