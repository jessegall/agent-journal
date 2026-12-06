<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Models\NotificationOccurrence;
use App\Notifications\Models\NotificationReceipt;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Notifications\Generated\NotificationReceiptResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The NotificationReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in NotificationReceiptResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<NotificationReceipt>
 *
 * @method static ScopedRecords<NotificationReceipt, NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>, NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>, NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>, NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>> visibleInScope(string $scopeId, int|null $beforeSequence, int $limit)
 * @method static ScopedRecords<NotificationReceipt, NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>, NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>, NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>, NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>> unreadThrough(string $scopeId, int $afterSequence, int $through, int $limit)
 * @method static ScopedRecords<NotificationReceipt, NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>, NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>, NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>, NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>> inScope(string $scopeId, string $id)
 * @method static ScopedRecords<NotificationReceipt, NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>, NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>, NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>, NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>> allForTarget(string $scopeId, string $targetKey, string $targetId, int $limit)
 * @method static ScopedRecords<NotificationReceipt, NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>, NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>, NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>, NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>> forTarget(string $scopeId, string $targetKey, string $targetId)
 */
class NotificationReceiptResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use NotificationReceiptResolverMakers<T>
     */
    use NotificationReceiptResolverMakers;

    /**
     * The scope's visible receipts newest first by sequence, older than the given sequence when one is given, with their occurrences; at most the given number.
     *
     * @return ScopedRecords<NotificationReceipt, NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>, NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>, NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>, NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>>
     */
    protected static function scopeVisibleInScope(string $scopeId, int|null $beforeSequence, int $limit): ScopedRecords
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
     * @return ScopedRecords<NotificationReceipt, NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>, NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>, NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>, NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>>
     */
    protected static function scopeUnreadThrough(string $scopeId, int $afterSequence, int $through, int $limit): ScopedRecords
    {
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
     * @return ScopedRecords<NotificationReceipt, NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>, NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>, NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>, NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>>
     */
    protected static function scopeInScope(string $scopeId, string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inScope($scopeId)->whereKey($id));
    }

    /**
     * The scope's receipts that lead to this target, at most the given number.
     *
     * @return ScopedRecords<NotificationReceipt, NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>, NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>, NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>, NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>>
     */
    protected static function scopeAllForTarget(string $scopeId, string $targetKey, string $targetId, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inScope($scopeId)
            ->ofOccurrences(NotificationOccurrence::query()->subjectTarget($targetKey, $targetId))
            ->limit($limit));
    }

    /**
     * The scope's receipt of the occurrence that leads to this target, when the scope holds one.
     *
     * @return ScopedRecords<NotificationReceipt, NotificationReceiptResolver<NotificationReceipt> & RecordResolver<NotificationReceipt>, NotificationReceiptResolver<Option<NotificationReceipt>> & OptionResolver<NotificationReceipt>, NotificationReceiptResolver<Collection<int, NotificationReceipt>> & CollectionResolver<NotificationReceipt>, NotificationReceiptResolver<LengthAwarePaginator<int, NotificationReceipt>> & PaginatorResolver<NotificationReceipt>>
     */
    protected static function scopeForTarget(string $scopeId, string $targetKey, string $targetId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inScope($scopeId)
            ->ofOccurrences(NotificationOccurrence::query()->subjectTarget($targetKey, $targetId)));
    }
}
