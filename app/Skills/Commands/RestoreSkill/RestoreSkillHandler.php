<?php

declare(strict_types=1);

namespace App\Skills\Commands\RestoreSkill;

use App\Bus\Contracts\CommandHandler;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Skills\StoredSkillWrites;

final readonly class RestoreSkillHandler implements CommandHandler
{
    public function __construct(private StoredSkillWrites $writes) {}

    public function handle(RestoreSkillCommand $command): SkillRevisionResult
    {
        $skillId = $command->skill;

        $inputDigest = hash('sha256', "{$skillId}|{$command->revision}|{$command->expectedRevision}");

        return $this->writes->once($command->requestId, $inputDigest, function () use ($command, $skillId) {
            $skill = Skill::findLockedVisible($skillId);
            $skill->assertWritableAt($command->expectedRevision);
            $earlier = SkillRevision::findNumbered($skill, $command->revision);

            $condition = $this->writes->checkedCondition($skill->key, $earlier->draft);

            return $this->writes->restoreFrom(
                $skill,
                $earlier,
                $condition,
                $this->writes->author(),
            );
        });
    }
}
