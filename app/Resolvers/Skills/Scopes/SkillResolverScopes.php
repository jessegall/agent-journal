<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Scopes;

use App\Models\Support\JournalBuilder;
use App\Skills\Dtos\SkillKey;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of SkillResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait SkillResolverScopes
{
    public const Closure VISIBLE_IN = self::scopeVisibleIn(...);

    public const Closure WITH_KEY = self::scopeWithKey(...);

    public const Closure UNRETIRED = self::scopeUnretired(...);

    public const Closure IN_KEY_ORDER = self::scopeInKeyOrder(...);

    public const Closure NUMBERED_IN_JOURNAL = self::scopeNumberedInJournal(...);

    public const Closure WITH_REFERENCE = self::scopeWithReference(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeVisibleIn(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $environment) => $query->visibleIn($environment), $input->environment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithKey(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, SkillKey $key) => $query->withKey($key), $input->key);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnretired(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unretired());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInKeyOrder(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inKeyOrder());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNumberedInJournal(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numberedInJournal($number), $input->number);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithReference(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->withReference($reference), $input->reference);
    }
}
