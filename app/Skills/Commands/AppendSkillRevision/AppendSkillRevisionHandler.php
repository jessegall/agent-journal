<?php

declare(strict_types=1);

namespace App\Skills\Commands\AppendSkillRevision;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\ConditionTree;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Appends the revision under the skill's lock, numbered after its last, and makes it current.
 */
final readonly class AppendSkillRevisionHandler implements CommandHandler
{
    /**
     * @param  SkillResolver<Skill>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private SkillResolver $skill,

        // ----------[ Dependencies ]----------

        private ConditionTree $conditions,

    ) {}

    public function handle(AppendSkillRevisionCommand $command): SkillRevision
    {
        $skill = $this->skill->resolve();

        $draft = $command->draft;

        $condition = $this->conditions->fromJson($draft->conditionJson());
        $number = $skill->next_revision_number;
        $revision = $skill->createSkillRevision(
            $draft,
            $condition,
            $command->author,
            $command->sourceKey,
            $command->sourceDigest,
            $number,
        );

        $skill->makeCurrent($revision);

        return $revision;
    }
}
