<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Skills\Dtos\SkillKey;
use App\Skills\Dtos\Support\SkillKeySelection;
use App\Skills\Models\Skill;
use PhpOption\Option;

/**
 * The stored skill under this key; none when no skill has it.
 *
 * @extends AbstractResolver<Option<Skill>>
 */
final class KeyedSkillResolver extends AbstractResolver
{
    /**
     * @param  SkillResolver<Option<Skill>>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(SkillResolver::WITH_KEY)]
        private readonly SkillResolver $skill,

    ) {}

    /**
     * The resolver of the stored skill under this key.
     */
    public static function withKey(SkillKey $key): self
    {
        $selection = new SkillKeySelection($key);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Skill>
     */
    protected function resolveValue(): Option
    {
        return $this->skill->resolve();
    }
}
