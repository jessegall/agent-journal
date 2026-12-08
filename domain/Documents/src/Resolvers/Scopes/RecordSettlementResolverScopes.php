<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of RecordSettlementResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait RecordSettlementResolverScopes
{
    public const Closure ON_RECORD = self::scopeOnRecord(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOnRecord(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->onRecord($type, $id), $input->type, $input->id);
    }
}
