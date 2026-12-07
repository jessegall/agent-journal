<?php

declare(strict_types=1);

namespace App\Notifications\Models;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Messages\Events\NotificationsChanged;
use App\Notifications\Events\NotificationsMarkAllAdvanced;
use App\Notifications\Events\NotificationsMarkAllFinished;
use App\Notifications\Events\NotificationsMarkAllStarted;
use App\Notifications\Models\Concerns\Api\NotificationScopeRelationApi;
use App\Notifications\Resources\NotificationScopeResource;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
final class NotificationScope extends JournalModel implements RootModel
{
    use Linkable;
    use NotificationScopeRelationApi;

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
     * The recipient's scope under its lock, creating an empty scope when needed.
     */
    public static function create(string $key, ActorReference $recipient): self
    {
        $scope = new self();
        $scope->prepare($key, $recipient);
        $scope->insertIfAbsent();

        return $scope->newQuery()->locked()->ofRecipient($key, $recipient)->firstOrFail();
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

    // ----------[ Getters ]----------

    /**
     * The visible receipts older than the sequence, newest first, with their occurrences, at most this many.
     *
     * @return Collection<int, NotificationReceipt>
     */
    public function visibleReceiptsBefore(int|null $beforeSequence, int $limit): Collection
    {
        return $this->receipts()->visible()->beforeSequence($beforeSequence)->newestSequenceFirst()->with('occurrence')
            ->limit($limit)->get();
    }

    /**
     * The visible unread receipts after one sequence and up to another, in sequence order, at most this many.
     *
     * @return Collection<int, NotificationReceipt>
     */
    public function unreadReceiptsThrough(int $afterSequence, int $through, int $limit): Collection
    {
        return $this->receipts()->unread()->visible()->inSequenceRange($afterSequence, $through)->inSequenceOrder()
            ->limit($limit)->get();
    }

    /**
     * The receipt with this id, none when the scope holds no such receipt.
     *
     * @return Option<NotificationReceipt>
     */
    public function receiptWithId(string $id): Option
    {
        return Option::fromValue($this->receipts()->find($id));
    }

    /**
     * The receipts of occurrences about this subject, at most this many.
     *
     * @return Collection<int, NotificationReceipt>
     */
    public function receiptsAbout(string $targetKey, string $targetId, int $limit): Collection
    {
        return $this->receipts()
            ->whereHas('occurrence', static fn (Builder $occurrence) => $occurrence->subjectTarget($targetKey, $targetId))
            ->limit($limit)
            ->get();
    }

    /**
     * The receipt of an occurrence about this subject, none when the scope holds none.
     *
     * @return Option<NotificationReceipt>
     */
    public function receiptAbout(string $targetKey, string $targetId): Option
    {
        return Option::fromValue($this->receiptsAbout($targetKey, $targetId, 1)->first());
    }

    /**
     * The visible receipts of occurrences that target one of these records, at most this many.
     *
     * @param  Builder<*>  $ids
     * @return list<NotificationReceipt>
     */
    public function visibleReceiptsTargeting(string $targetKey, Builder $ids, int $limit): array
    {
        $receipts = $this->receipts()
            ->visible()
            ->whereHas('occurrence', static fn (Builder $occurrence) => $occurrence->targeting($targetKey, $ids))
            ->limit($limit)
            ->get()
            ->all();

        return array_values($receipts);
    }

    /**
     * The scope's receipts among these ids, with their occurrences, by id.
     *
     * @param  list<string>  $ids
     * @return array<string, NotificationReceipt>
     */
    public function receiptsAmong(array $ids): array
    {
        return $this->receipts()->whereKey($ids)->with('occurrence')->get()->keyBy('id')->all();
    }

    /**
     * The changes after one version and up to another, in version order, at most this many.
     *
     * @return Collection<int, NotificationChange>
     */
    public function changesBetween(int $afterVersion, int $throughVersion, int $limit): Collection
    {
        return $this->changes()->versionedBetween($afterVersion, $throughVersion)->inVersionOrder()->limit($limit)->get();
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): NotificationScopeResource
    {
        return NotificationScopeResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The version of the oldest change still kept, none when no change is kept.
     *
     * @return Attribute<Option<int>, never>
     */
    protected function oldestChangeVersion(): Attribute
    {
        return Accessor::get(function () {
            $version = $this->changes()->min('version');

            return Option::fromValue($version)->map(intval(...));
        });
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<NotificationChange, $this>
     */
    public function changes(): HasMany
    {
        return $this->hasMany(NotificationChange::class, 'scope_id');
    }

    /**
     * @return HasMany<NotificationReceipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(NotificationReceipt::class, 'scope_id');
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
