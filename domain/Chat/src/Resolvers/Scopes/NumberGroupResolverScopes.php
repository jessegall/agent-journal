<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of NumberGroupResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait NumberGroupResolverScopes
{
    public const Closure FOR_RECORDS = self::scopeForRecords(...);

    public const Closure NAMED = self::scopeNamed(...);

    public const Closure OF_JOURNAL = self::scopeOfJournal(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForRecords(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $holderType, string $holderId, string $recordType) => $query->forRecords($holderType, $holderId, $recordType), $input->holderType, $input->holderId, $input->recordType);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNamed(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $name) => $query->named($name), $input->name);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfJournal(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $recordType) => $query->ofJournal($recordType), $input->recordType);
    }
}
