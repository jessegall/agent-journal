<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Shell\Models\ShellReceipt;
use App\Shell\ReceiptCaller;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShellReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellReceipt>
 *
 * @method ShellReceiptResolver one(string $id)
 * @method ShellReceiptResolver option(string $id)
 * @method ShellReceiptResolver collection(string ...$ids)
 * @method ShellReceiptResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection pastRetention(CarbonImmutable $now, int $batch)
 * @method ShellReceiptResolver readableKeysFor(list $ids)
 * @method ShellReceiptResolver hasCommandBySince(string $command, string $authorId, CarbonImmutable $since)
 * @method ShellReceiptResolver forCallerRequest(ReceiptCaller $caller, string $command, string $requestKey)
 * @method ShellReceiptResolver lockedFor(ReceiptCaller $caller, class-string $command, string $requestKey)
 * @method ScopedRecordSelection withRequestKey(string $requestKey)
 * @method ScopedRecordSelection currentWithRequestKey(string $requestKey)
 */
class ShellReceiptResolver extends ModelResolver
{
    /**
     * @return class-string<ShellReceipt>
     */
    public static function modelClass(): string
    {
        return ShellReceipt::class;
    }

    /**
     * The next receipts past their retention, at most the batch given, locked for a change.
     *
     * @return ScopedRecordSelection<ShellReceipt>
     */
    protected static function scopePastRetention(CarbonImmutable $now, int $batch): ScopedRecordSelection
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
    protected static function scopeReadableKeysFor(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readReadableKeysFor($query, $ids));
    }

    /**
     * @param  JournalBuilder<ShellReceipt>  $query
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private static function readReadableKeysFor(JournalBuilder $query, array $ids): array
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
    protected static function scopeHasCommandBySince(string $command, string $authorId, CarbonImmutable $since): self
    {
        return self::reading(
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
    protected static function scopeForCallerRequest(ReceiptCaller $caller, string $command, string $requestKey): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForCallerRequest($query, $caller, $command, $requestKey));
    }

    /**
     * @param  JournalBuilder<ShellReceipt>  $query
     */
    private static function readForCallerRequest(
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
    protected static function scopeLockedFor(ReceiptCaller $caller, string $command, string $requestKey): self
    {
        return self::reading(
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
     * @return ScopedRecordSelection<ShellReceipt>
     */
    protected static function scopeWithRequestKey(string $requestKey): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withRequestKey($requestKey));
    }

    /**
     * The newest receipt of this request key under the current contract.
     *
     * @return ScopedRecordSelection<ShellReceipt>
     */
    protected static function scopeCurrentWithRequestKey(string $requestKey): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withContractMajor(ShellReceipt::CONTRACT_MAJOR)
            ->withRequestKey($requestKey)
            ->newestCreatedFirst());
    }
}
