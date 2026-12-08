<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of ActivityMarkResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ActivityMarkResolverScopes
{
    public const Closure FOR_SOURCE = self::scopeForSource(...);

    public const Closure IN_CHAT = self::scopeInChat(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForSource(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $source) => $query->forSource($source), $input->source);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInChat(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $chatId) => $query->inChat($chatId), $input->chatId);
    }
}
