<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Skills\Data\SkillRecipient;
use App\Skills\Models\Skill;
use App\Skills\StoredSkill;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\DelegatingResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The current revision of every unretired stored skill visible in this environment, read in two queries.
 *
 * @extends DelegatingResolver<Collection<int, StoredSkill>>
 */
#[Scoped]
final class StoredSkillsResolver extends DelegatingResolver
{
    private const int MOST_SKILLS = 1_000;

    private function __construct(
        #[Resolver(factory: [self::activeSkillsResolverOf(...), StoredSkillsOfSkillsResolver::class])]
        private readonly StoredSkillsOfSkillsResolver $storedSkillsResolver,
    ) {}

    protected function delegate(): StoredSkillsOfSkillsResolver
    {
        return $this->storedSkillsResolver;
    }

    /**
     * @return SkillResolver<Collection<int, Skill>> & CollectionResolver<Skill>
     */
    private static function activeSkillsResolverOf(): SkillResolver&CollectionResolver
    {
        return SkillResolver::withScope(self::activeSkills(...))->many();
    }

    /**
     * @param  JournalBuilder<Skill>  $query
     */
    private static function activeSkills(JournalBuilder $query): void
    {
        $query->visibleIn(SkillRecipient::ENVIRONMENT)->unretired()->inKeyOrder()->limit(self::MOST_SKILLS);
    }
}
