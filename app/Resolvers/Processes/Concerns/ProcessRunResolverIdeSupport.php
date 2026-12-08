<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Concerns;

use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ProcessRunResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ProcessRunResolverIdeSupport
{
    /**
     * @return class-string<ProcessRun>
     */
    public static function modelClass(): string
    {
        return ProcessRun::class;
    }

    /**
     * The ProcessRun of the id; a missing one is refused by name.
     *
     * @return ProcessRunResolver<ProcessRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProcessRun of the id, or none.
     *
     * @return ProcessRunResolver<Option<ProcessRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProcessRun of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProcessRunResolver<Collection<int, ProcessRun>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
