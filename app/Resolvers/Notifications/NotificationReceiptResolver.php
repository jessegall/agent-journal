<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Models\NotificationOccurrence;
use App\Notifications\Models\NotificationReceipt;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The NotificationReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NotificationReceipt>
 *
 * @method NotificationReceiptResolver one(string $id)
 * @method NotificationReceiptResolver option(string $id)
 * @method NotificationReceiptResolver collection(string ...$ids)
 * @method NotificationReceiptResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection visibleInScope(string $scopeId, int|null $beforeSequence, int $limit)
 * @method ScopedRecordSelection unreadThrough(string $scopeId, int $afterSequence, int $through, int $limit)
 * @method ScopedRecordSelection inScopeWithId(string $scopeId, string $id)
 * @method ScopedRecordSelection allForTarget(string $scopeId, string $targetKey, string $targetId, int $limit)
 * @method ScopedRecordSelection forTarget(string $scopeId, string $targetKey, string $targetId)
 * @method NotificationReceiptResolver visibleWithTargetIn(string $scopeId, string $targetKey, Builder $ids, int $limit)
 * @method NotificationReceiptResolver amongWithOccurrences(list $ids)
 */
class NotificationReceiptResolver extends ModelResolver
{
    /**
     * @return class-string<NotificationReceipt>
     */
    public static function modelClass(): string
    {
        return NotificationReceipt::class;
    }

    /**
     * The scope's visible receipts newest first by sequence, older than the given sequence when one is given, with their occurrences; at most the given number.
     *
     * @return ScopedRecordSelection<NotificationReceipt>
     */
    protected static function scopeVisibleInScope(string $scopeId, int|null $beforeSequence, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inScope($scopeId)
            ->visible()
            ->beforeSequence($beforeSequence)
            ->newestSequenceFirst()
            ->with('occurrence')
            ->limit($limit));
    }

    /**
     * The scope's unread visible receipts after one sequence up to the watermark, oldest first, at most the limit: a seek on the scope's unread index that never reads read or hidden history.
     *
     * @return ScopedRecordSelection<NotificationReceipt>
     */
    protected static function scopeUnreadThrough(
        string $scopeId,
        int $afterSequence,
        int $through,
        int $limit,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inScope($scopeId)
            ->unread()
            ->visible()
            ->inSequenceRange($afterSequence, $through)
            ->inSequenceOrder()
            ->limit($limit));
    }

    /**
     * The receipt of this id, only when it belongs to the scope.
     *
     * @return ScopedRecordSelection<NotificationReceipt>
     */
    protected static function scopeInScopeWithId(string $scopeId, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inScope($scopeId)->whereKey($id));
    }

    /**
     * The scope's receipts that lead to this target, at most the given number.
     *
     * @return ScopedRecordSelection<NotificationReceipt>
     */
    protected static function scopeAllForTarget(
        string $scopeId,
        string $targetKey,
        string $targetId,
        int $limit,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inScope($scopeId)
            ->ofOccurrences(NotificationOccurrence::query()->subjectTarget($targetKey, $targetId))
            ->limit($limit));
    }

    /**
     * The scope's receipt of the occurrence that leads to this target, when the scope holds one.
     *
     * @return ScopedRecordSelection<NotificationReceipt>
     */
    protected static function scopeForTarget(string $scopeId, string $targetKey, string $targetId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inScope($scopeId)
            ->ofOccurrences(NotificationOccurrence::query()->subjectTarget($targetKey, $targetId)));
    }

    /**
     * The scope's visible receipts of one target type whose target id the query lists, at most the given number.
     *
     * @param  Builder<*>  $ids
     * @return NotificationReceiptResolver<list<NotificationReceipt>>
     */
    protected static function scopeVisibleWithTargetIn(string $scopeId, string $targetKey, Builder $ids, int $limit): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readVisibleWithTargetIn($query, $scopeId, $targetKey, $ids, $limit),
        );
    }

    /**
     * @param  JournalBuilder<NotificationReceipt>  $query
     * @param  Builder<*>  $ids
     * @return list<NotificationReceipt>
     */
    private static function readVisibleWithTargetIn(
        JournalBuilder $query,
        string $scopeId,
        string $targetKey,
        Builder $ids,
        int $limit,
    ): array {
        $receipts = $query
            ->inScope($scopeId)
            ->visible()
            ->ofOccurrences(NotificationOccurrence::query()->targeting($targetKey, $ids))
            ->limit($limit)
            ->get();

        return array_values($receipts->all());
    }

    /**
     * The receipts of these ids with their occurrences, by id.
     *
     * @param  list<string>  $ids
     * @return NotificationReceiptResolver<array<string, NotificationReceipt>>
     */
    protected static function scopeAmongWithOccurrences(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAmongWithOccurrences($query, $ids));
    }

    /**
     * @param  JournalBuilder<NotificationReceipt>  $query
     * @param  list<string>  $ids
     * @return array<string, NotificationReceipt>
     */
    private static function readAmongWithOccurrences(JournalBuilder $query, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $query->whereKey($ids)->with('occurrence')->get()->keyBy('id')->all();
    }
}
