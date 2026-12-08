<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Shell\Scopes\ShellReceiptResolverScopes;
use App\Shell\Models\ShellReceipt;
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
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ShellReceiptResolver<Collection<int, ShellReceipt>>
     */
    public static function collection(string|iterable ...$ids): self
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
     * The receipt of the request with this key.
     *
     * @return ScopedRecordSelection<ShellReceipt>
     */
    public static function withRequestKey(string $requestKey): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withRequestKey($requestKey));
    }
}
