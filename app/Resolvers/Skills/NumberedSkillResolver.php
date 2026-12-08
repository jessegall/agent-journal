<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Records\Dtos\Support\RecordNumberSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Skills\Models\Skill;
use PhpOption\Option;

/**
 * The skill of this number; none when no skill has it.
 *
 * @extends AbstractResolver<Option<Skill>>
 */
final class NumberedSkillResolver extends AbstractResolver
{
    /**
     * @param  SkillResolver<Option<Skill>>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(SkillResolver::NUMBERED_IN_JOURNAL)]
        private readonly SkillResolver $skill,

    ) {}

    /**
     * The resolver of the skill of this number.
     */
    public static function withNumber(int $number): self
    {
        $selection = new RecordNumberSelection($number);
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
