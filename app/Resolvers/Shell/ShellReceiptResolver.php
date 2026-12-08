<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Shell\Scopes\ShellReceiptResolverScopes;
use App\Shell\Models\ShellReceipt;
use App\Shell\ReceiptCaller;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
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
 */
class ShellReceiptResolver extends ModelResolver
{
    use ShellReceiptResolverScopes;

    /**
     * @return class-string<ShellReceipt>
     */
    public static function modelClass(): string
    {
        return ShellReceipt::class;
    }

    /**
     * The ShellReceipt of the id; a missing one is refused by name.
     *
     * @return ShellReceiptResolver<ShellReceipt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShellReceipt of the id, or none.
     *
     * @return ShellReceiptResolver<Option<ShellReceipt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShellReceipt of the ids, in key order; a missing one is refused by name.
     *
     * @return ShellReceiptResolver<Collection<int, ShellReceipt>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The next receipts past their retention, at most the batch given, locked for a change.
     *
     * @return ScopedRecordSelection<ShellReceipt>
     */
    public static function pastRetention(CarbonImmutable $now, int $batch): ScopedRecordSelection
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
    public static function readableKeysFor(array $ids): self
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
        if (! self::hasRecordIds($ids)) {
            return [];
        }

        return $query->whereKey($ids)->pluck('request_key', 'id')->all();
    }

    /**
     * The caller's receipt of the command under the key, read without a lock, if it has one.
     *
     * @return ShellReceiptResolver<ShellReceipt|null>
     */
    public static function forCallerRequest(ReceiptCaller $caller, string $command, string $requestKey): self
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
    public static function lockedFor(ReceiptCaller $caller, string $command, string $requestKey): self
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
    public static function withRequestKey(string $requestKey): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withRequestKey($requestKey));
    }

    /**
     * @param  array<array-key, mixed>  $ids
     *
     * @phpstan-assert-if-true !array{} $ids
     */
    private static function hasRecordIds(array $ids): bool
    {
        return $ids !== [];
    }
}
