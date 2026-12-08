<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Resolvers\ScriptTestRunResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ScriptTestRunResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ScriptTestRunResolverIdeSupport
{
    /**
     * @return class-string<ScriptTestRun>
     */
    public static function modelClass(): string
    {
        return ScriptTestRun::class;
    }

    /**
     * The ScriptTestRun of the id; a missing one is refused by name.
     *
     * @return ScriptTestRunResolver<ScriptTestRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ScriptTestRun of the id, or none.
     *
     * @return ScriptTestRunResolver<Option<ScriptTestRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ScriptTestRun of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ScriptTestRunResolver<Collection<int, ScriptTestRun>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
