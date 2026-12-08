<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Concerns;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;

/**
 * The reads by id of AgentResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait AgentResolverIdeSupport
{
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
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return AgentResolver<Collection<int, Agent>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
