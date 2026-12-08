<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Concerns;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of AgentSessionResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait AgentSessionResolverIdeSupport
{
    /**
     * @return class-string<AgentSession>
     */
    public static function modelClass(): string
    {
        return AgentSession::class;
    }

    /**
     * The AgentSession of the id; a missing one is refused by name.
     *
     * @return AgentSessionResolver<AgentSession>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The AgentSession of the id, or none.
     *
     * @return AgentSessionResolver<Option<AgentSession>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every AgentSession of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return AgentSessionResolver<Collection<int, AgentSession>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
