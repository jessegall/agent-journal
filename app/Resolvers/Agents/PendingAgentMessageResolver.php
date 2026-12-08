<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\PendingAgentMessage;
use App\Resolvers\Agents\Scopes\PendingAgentMessageResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PendingAgentMessage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingAgentMessage>
 */
class PendingAgentMessageResolver extends ModelResolver
{
    use PendingAgentMessageResolverScopes;

    /**
     * @return class-string<PendingAgentMessage>
     */
    public static function modelClass(): string
    {
        return PendingAgentMessage::class;
    }

    /**
     * The PendingAgentMessage of the id; a missing one is refused by name.
     *
     * @return PendingAgentMessageResolver<PendingAgentMessage>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The PendingAgentMessage of the id, or none.
     *
     * @return PendingAgentMessageResolver<Option<PendingAgentMessage>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every PendingAgentMessage of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return PendingAgentMessageResolver<Collection<int, PendingAgentMessage>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
