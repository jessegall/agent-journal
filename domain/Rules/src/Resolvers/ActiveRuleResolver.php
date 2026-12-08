<?php

declare(strict_types=1);

namespace Domain\Rules\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Rules\Models\Rule;
use Illuminate\Support\Collection;

/**
 * The rules that hold now, oldest first, with what an agent is reminded of.
 *
 * @extends AbstractResolver<list<Rule>>
 */
final class ActiveRuleResolver extends AbstractResolver
{
    /**
     * @param  RuleResolver<Collection<int, Rule>>  $rules
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(RuleResolver::REMINDED_OLDEST_FIRST)]
        private readonly RuleResolver $rules,

    ) {}

    /**
     * The resolver of the rules that hold now.
     */
    public static function now(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    /**
     * @return list<Rule>
     */
    protected function resolveValue(): array
    {
        return array_values($this->rules->resolve()->all());
    }
}
