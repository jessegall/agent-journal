<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Skills;

use App\Deprecated\Skills\Models\DisabledSkill;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;
use App\Deprecated\Resolvers\Skills\DisabledSkillResolver;

/**
 * The keys of the skills the owner disabled, as many as a list reads.
 *
 * @extends AbstractResolver<list<string>>
 *
 * @deprecated
 */
final class DisabledSkillKeysResolver extends AbstractResolver
{
    /**
     * @param  DisabledSkillResolver<Collection<int, DisabledSkill>>  $skills
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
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
        return array_values($this->skills->listed()->resolve()->pluck('skill_key')->all());
    }
}
