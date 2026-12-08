<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Skills\Scopes\ReadyGenerationScope;
use App\Skills\Models\SkillGeneration;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The newest ready skill generation; none before the journal has one.
 *
 * @extends AbstractResolver<Option<SkillGeneration>>
 */
final class ReadyGenerationResolver extends AbstractResolver
{
    /**
     * @param  SkillGenerationResolver<Option<SkillGeneration>>  $generation
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(new ReadyGenerationScope())]
        private readonly SkillGenerationResolver $generation,

    ) {}

    /**
     * The resolver of the newest ready generation.
     */
    public static function newest(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    /**
     * @return Option<SkillGeneration>
     */
    protected function resolveValue(): Option
    {
        return $this->generation->resolve();
    }
}
