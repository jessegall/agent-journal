<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Concerns;

use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of AgentStackRecordResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait AgentStackRecordResolverIdeSupport
{
    /**
     * @return class-string<AgentStackRecord>
     */
    public static function modelClass(): string
    {
        return AgentStackRecord::class;
    }

    /**
     * The AgentStackRecord of the id; a missing one is refused by name.
     *
     * @return AgentStackRecordResolver<AgentStackRecord>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The AgentStackRecord of the id, or none.
     *
     * @return AgentStackRecordResolver<Option<AgentStackRecord>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every AgentStackRecord of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return AgentStackRecordResolver<Collection<int, AgentStackRecord>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
