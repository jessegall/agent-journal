<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Concerns;

use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Shell\Models\ClassificationRule;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ClassificationRuleResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ClassificationRuleResolverIdeSupport
{
    /**
     * @return class-string<ClassificationRule>
     */
    public static function modelClass(): string
    {
        return ClassificationRule::class;
    }

    /**
     * The ClassificationRule of the id; a missing one is refused by name.
     *
     * @return ClassificationRuleResolver<ClassificationRule>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ClassificationRule of the id, or none.
     *
     * @return ClassificationRuleResolver<Option<ClassificationRule>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ClassificationRule of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ClassificationRuleResolver<Collection<int, ClassificationRule>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
