<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Models;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Messages\Events\NotificationsChanged;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Notifications\Events\NotificationsMarkAllAdvanced;
use App\Deprecated\Notifications\Events\NotificationsMarkAllFinished;
use App\Deprecated\Notifications\Events\NotificationsMarkAllStarted;
use App\Deprecated\Notifications\Models\Concerns\Api\NotificationScopeRelationApi;
use App\Deprecated\Notifications\Resources\NotificationScopeResource;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\Option;
use App\Deprecated\Notifications\Models\NotificationChange;
use App\Deprecated\Notifications\Models\NotificationReceipt;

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
 * @property-read Collection<int, NotificationChange> $changes
 * @property-read int|null $changes_count
 * @property-read Option<int> $oldest_change_version
 * @property-read Collection<int, NotificationReceipt> $receipts
 * @property-read int|null $receipts_count
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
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
     * The recipient's empty scope. The caller has asked, under its lock, that the recipient has none.
     */
    public static function create(string $key, ActorReference $recipient): self
    {
        $scope = new self();
        $scope->prepare($key, $recipient);
        $scope->saveAndAssert();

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
        if ($this->hasMarkedThrough($through)) {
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

    // ----------[ Predicates ]----------

    public function isMarkingAll(): bool
    {
        return $this->mark_all_through !== null;
    }

    // ----------[ Getters ]----------

    /**
     * The visible receipts older than the sequence, newest first, with their occurrences, at most this many.
     *
     * @return Collection<int, NotificationReceipt>
     */
    public function visibleReceiptsBefore(int|null $sequence, int $limit): Collection
    {
        return $this->receipts()->visible()->beforeSequence($sequence)->newestSequenceFirst()->loadingOccurrence()
            ->limit($limit)->get();
    }

    /**
     * The next visible unread receipts the Mark all under way marks, after where it reached and up to its watermark,
     * in sequence order, at most this many; none while no Mark all waits.
     *
     * @return list<NotificationReceipt>
     */
    public function nextMarkAllBatch(int $limit): array
    {
        $through = $this->mark_all_through;

        if ($through === null) {
            return [];
        }

        $receipts = $this->receipts()->unread()->visible()->inSequenceRange($this->mark_all_after, $through)
            ->inSequenceOrder()->limit($limit)->get();

        return array_values($receipts->all());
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
    public function receiptsForSubject(string $targetKey, string $targetId, int $limit): Collection
    {
        return $this->receipts()->forSubject($targetKey, $targetId)->limit($limit)->get();
    }

    /**
     * The receipt of an occurrence about this subject, none when the scope holds none.
     *
     * @return Option<NotificationReceipt>
     */
    public function receiptForSubject(string $targetKey, string $targetId): Option
    {
        return Option::fromValue($this->receiptsForSubject($targetKey, $targetId, 1)->first());
    }

    /**
     * The visible receipts of occurrences that target one of these records, at most this many.
     *
     * @param  string|list<string>  ...$ids
     * @return list<NotificationReceipt>
     */
    public function visibleReceiptsTargeting(string $targetKey, int $limit, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $receipts = $this->receipts()
            ->visible()
            ->ofOccurrencesTargeting($targetKey, $flatIds)
            ->limit($limit)
            ->get()
            ->all();

        return array_values($receipts);
    }

    /**
     * The scope's receipts among these ids, with their occurrences, by id.
     *
     * @param  string|list<string>  ...$ids
     * @return array<string, NotificationReceipt>
     */
    public function receiptsAmong(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        return $this->receipts()->whereKey($flatIds)->loadingOccurrence()->get()->keyBy('id')->all();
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
    #[Scope, ResolverNarrowing]
    protected function pendingMarkAll(Builder $query): void
    {
        $query->whereNotNull('mark_all_through')->orderBy('updated_at')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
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
    #[Scope, ResolverNarrowing]
    protected function ofUsers(Builder $query): void
    {
        $query->where('recipient_type', User::storedType());
    }

    /** @phpstan-assert-if-true !=null $this->mark_all_through */
    private function hasMarkedThrough(int $through): bool
    {
        return $this->mark_all_through !== null && $this->mark_all_through >= $through;
    }
}
