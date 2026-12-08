<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Models\DisabledSkill;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The keys of the skills the owner disabled, as many as a list reads.
 *
 * @extends AbstractResolver<list<string>>
 */
final class DisabledSkillKeysResolver extends AbstractResolver
{
    /**
     * @param  DisabledSkillResolver<Collection<int, DisabledSkill>>  $skills
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(DisabledSkillResolver::LISTED)]
        private readonly DisabledSkillResolver $skills,

    ) {}

    /**
     * The resolver of every disabled skill's key.
     */
    public static function all(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        return array_values($this->skills->resolve()->pluck('skill_key')->all());
    }
}
