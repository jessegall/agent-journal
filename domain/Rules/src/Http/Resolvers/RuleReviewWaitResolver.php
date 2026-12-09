<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use Illuminate\Database\Eloquent\Collection;

/**
 * Whether any rule waits for a user's review.
 *
 * @extends AbstractResolver<bool>
 */
final class RuleReviewWaitResolver extends AbstractResolver
{
    /**
     * @param  RuleResolver<Collection<int, Rule>>  $rules
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(RuleResolver::AWAITING_REVIEW)]
        private readonly RuleResolver $rules,

    ) {}

    /**
     * The resolver of whether a rule waits for review now.
     */
    public static function now(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    protected function resolveValue(): bool
    {
        return $this->rules->exists();
    }
}
