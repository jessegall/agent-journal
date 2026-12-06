<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Shell\Generated\ShellReceiptResolverMakers;
use App\Shell\Models\ShellReceipt;
use App\Shell\ReceiptCaller;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShellReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShellReceiptResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ShellReceipt>
 *
 * @method static ScopedRecords<ShellReceipt, ShellReceiptResolver<ShellReceipt> & RecordResolver<ShellReceipt>, ShellReceiptResolver<Option<ShellReceipt>> & OptionResolver<ShellReceipt>, ShellReceiptResolver<Collection<int, ShellReceipt>> & CollectionResolver<ShellReceipt>, ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>> & PaginatorResolver<ShellReceipt>> pastRetention(CarbonImmutable $now, int $batch)
 * @method static ScopedRecords<ShellReceipt, ShellReceiptResolver<ShellReceipt> & RecordResolver<ShellReceipt>, ShellReceiptResolver<Option<ShellReceipt>> & OptionResolver<ShellReceipt>, ShellReceiptResolver<Collection<int, ShellReceipt>> & CollectionResolver<ShellReceipt>, ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>> & PaginatorResolver<ShellReceipt>> withRequestKey(string $requestKey)
 * @method static ScopedRecords<ShellReceipt, ShellReceiptResolver<ShellReceipt> & RecordResolver<ShellReceipt>, ShellReceiptResolver<Option<ShellReceipt>> & OptionResolver<ShellReceipt>, ShellReceiptResolver<Collection<int, ShellReceipt>> & CollectionResolver<ShellReceipt>, ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>> & PaginatorResolver<ShellReceipt>> operationOf(string $requestKey)
 */
class ShellReceiptResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ShellReceiptResolverMakers<T>
     */
    use ShellReceiptResolverMakers;

    /**
     * The next receipts past their retention, at most the batch given, locked for a change.
     *
     * @return ScopedRecords<ShellReceipt, ShellReceiptResolver<ShellReceipt> & RecordResolver<ShellReceipt>, ShellReceiptResolver<Option<ShellReceipt>> & OptionResolver<ShellReceipt>, ShellReceiptResolver<Collection<int, ShellReceipt>> & CollectionResolver<ShellReceipt>, ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>> & PaginatorResolver<ShellReceipt>>
     */
    protected static function scopePastRetention(CarbonImmutable $now, int $batch): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->pastRetention($now)
            ->oldestFirst()
            ->limit($batch));
    }

    /**
     * The request keys of those receipts the current caller may read back, keyed by receipt id; another caller's
     * receipts are left out.
     *
     * @param  list<string>  $ids
     * @return ShellReceiptResolver<array<string, string>>
     */
    public static function readableKeysOf(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readReadableKeysOf($query, $ids));
    }

    /**
     * @param  JournalBuilder<ShellReceipt>  $query
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private static function readReadableKeysOf(JournalBuilder $query, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $query->whereKey($ids)->pluck('request_key', 'id')->all();
    }

    /**
     * Whether the actor ran the command under a request key of its own since the time, such as an agent reading its
     * numbered output after the command ended.
     *
     * @return ShellReceiptResolver<bool>
     */
    public static function hasCommandBySince(string $command, string $authorId, CarbonImmutable $since): self
    {
        return new self(
            static fn (JournalBuilder $query) => self::readHasCommandBySince($query, $command, $authorId, $since),
        );
    }

    /**
     * @param  JournalBuilder<ShellReceipt>  $query
     */
    private static function readHasCommandBySince(
        JournalBuilder $query,
        string $command,
        string $authorId,
        CarbonImmutable $since,
    ): bool {
        return $query->withoutGlobalScope('caller')->ofCommandBy($command, $authorId)->createdSince($since)
            ->exists();
    }

    /**
     * The caller's receipt of the command under the key, read without a lock, if it has one.
     *
     * @return ShellReceiptResolver<ShellReceipt|null>
     */
    public static function readFor(ReceiptCaller $caller, string $command, string $requestKey): self
    {
        return new self(static fn (JournalBuilder $query) => self::readReadFor($query, $caller, $command, $requestKey));
    }

    /**
     * @param  JournalBuilder<ShellReceipt>  $query
     */
    private static function readReadFor(
        JournalBuilder $query,
        ReceiptCaller $caller,
        string $command,
        string $requestKey,
    ): ShellReceipt|null {
        $query = $query->withoutGlobalScope('caller');
        $caller->limit($query);

        return $query->ofRequest($command, $requestKey)->first();
    }

    /**
     * The caller's receipt of the command under the key, locked for this transaction, if it has one.
     *
     * @param  class-string  $command
     * @return ShellReceiptResolver<ShellReceipt|null>
     */
    public static function lockedFor(ReceiptCaller $caller, string $command, string $requestKey): self
    {
        return new self(
            static fn (JournalBuilder $query) => self::readLockedFor($query, $caller, $command, $requestKey),
        );
    }

    /**
     * @param  JournalBuilder<ShellReceipt>  $query
     * @param  class-string  $command
     */
    private static function readLockedFor(
        JournalBuilder $query,
        ReceiptCaller $caller,
        string $command,
        string $requestKey,
    ): ShellReceipt|null {
        $query = $query->withoutGlobalScope('caller');
        $caller->limit($query);

        return $query->ofRequest($command, $requestKey)->locked()->first();
    }

    /**
     * The receipt of the request with this key.
     *
     * @return ScopedRecords<ShellReceipt, ShellReceiptResolver<ShellReceipt> & RecordResolver<ShellReceipt>, ShellReceiptResolver<Option<ShellReceipt>> & OptionResolver<ShellReceipt>, ShellReceiptResolver<Collection<int, ShellReceipt>> & CollectionResolver<ShellReceipt>, ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>> & PaginatorResolver<ShellReceipt>>
     */
    protected static function scopeWithRequestKey(string $requestKey): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withRequestKey($requestKey));
    }

    /**
     * The newest receipt of this request key under the current contract.
     *
     * @return ScopedRecords<ShellReceipt, ShellReceiptResolver<ShellReceipt> & RecordResolver<ShellReceipt>, ShellReceiptResolver<Option<ShellReceipt>> & OptionResolver<ShellReceipt>, ShellReceiptResolver<Collection<int, ShellReceipt>> & CollectionResolver<ShellReceipt>, ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>> & PaginatorResolver<ShellReceipt>>
     */
    protected static function scopeOperationOf(string $requestKey): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withContractMajor(ShellReceipt::CONTRACT_MAJOR)
            ->withRequestKey($requestKey)
            ->newestCreatedFirst());
    }
}
