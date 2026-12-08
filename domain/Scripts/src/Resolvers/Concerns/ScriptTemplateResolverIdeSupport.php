<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Resolvers\ScriptTemplateResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ScriptTemplateResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ScriptTemplateResolverIdeSupport
{
    /**
     * @return class-string<ScriptTemplate>
     */
    public static function modelClass(): string
    {
        return ScriptTemplate::class;
    }

    /**
     * The ScriptTemplate of the id; a missing one is refused by name.
     *
     * @return ScriptTemplateResolver<ScriptTemplate>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ScriptTemplate of the id, or none.
     *
     * @return ScriptTemplateResolver<Option<ScriptTemplate>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ScriptTemplate of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ScriptTemplateResolver<Collection<int, ScriptTemplate>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
