<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of NotificationOccurrenceResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait NotificationOccurrenceResolverScopes
{
    public const Closure KEYED = self::scopeKeyed(...);

    public const Closure TARGETING = self::scopeTargeting(...);

    public const Closure SUBJECT_TARGET = self::scopeSubjectTarget(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeKeyed(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->keyed($key), $input->key);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeTargeting(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $key, array $ids) => $query->targeting($key, $ids), $input->key, $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeSubjectTarget(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $targetKey, string $targetId) => $query->subjectTarget($targetKey, $targetId), $input->targetKey, $input->targetId);
    }
}
