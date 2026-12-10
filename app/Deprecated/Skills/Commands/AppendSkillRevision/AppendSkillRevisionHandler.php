<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\AppendSkillRevision;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Skills\SkillResolver;
use App\Deprecated\Skills\ConditionTree;
use App\Deprecated\Skills\Models\Skill;
use App\Deprecated\Skills\Models\SkillRevision;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Skills\Commands\AppendSkillRevision\AppendSkillRevisionCommand;

/**
 * Appends the revision under the skill's lock, numbered after its last, and makes it current.
 *
 * @deprecated
 */
final readonly class AppendSkillRevisionHandler implements CommandHandler
{
    /**
     * @param  SkillResolver<Skill>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SkillResolver $skill,

        // ----------[ Dependencies ]----------

        private ConditionTree $conditions,

    ) {}

    public function handle(AppendSkillRevisionCommand $command): SkillRevision
    {
        $skill = $this->skill->byId($command->skillId)->resolve();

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
