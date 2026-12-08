<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Models\SkillRefreshRequest;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * Whether a skill refresh request waits to be handled.
 *
 * @extends AbstractResolver<bool>
 */
final class PendingSkillRefreshResolver extends AbstractResolver
{
    /**
     * @param  SkillRefreshRequestResolver<Option<SkillRefreshRequest>>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(SkillRefreshRequestResolver::PENDING)]
        private readonly SkillRefreshRequestResolver $request,

    ) {}

    /**
     * The resolver of whether a refresh waits.
     */
    public static function now(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    protected function resolveValue(): bool
    {
        return $this->request->exists();
    }
}
