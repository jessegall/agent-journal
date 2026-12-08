<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Shell\Concerns\ShellReceiptResolverIdeSupport;
use App\Resolvers\Shell\Scopes\ShellReceiptResolverScopes;
use App\Shell\Models\ShellReceipt;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;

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
    use ShellReceiptResolverIdeSupport;
    use ShellReceiptResolverScopes;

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
}
