<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\Scopes\AgentResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;

/**
 * The Agent records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Agent>
 */
class AgentResolver extends ModelResolver
{
    use AgentResolverScopes;

    /**
     * @return class-string<Agent>
     */
    public static function modelClass(): string
    {
        return Agent::class;
    }

    /**
     * The Agent of the id; a missing one is refused by name.
     *
     * @return AgentResolver<Agent>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Agent of the id, or none.
     *
     * @return AgentResolver<Option<Agent>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Agent of the ids, in key order; a missing one is refused by name.
     *
     * @return AgentResolver<Collection<int, Agent>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
