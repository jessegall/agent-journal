<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of RuleResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait RuleResolverIdeSupport
{
    /**
     * @return class-string<Rule>
     */
    public static function modelClass(): string
    {
        return Rule::class;
    }

    /**
     * The Rule of the id; a missing one is refused by name.
     *
     * @return RuleResolver<Rule>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Rule of the id, or none.
     *
     * @return RuleResolver<Option<Rule>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Rule of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return RuleResolver<Collection<int, Rule>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
