<?php

declare(strict_types=1);

namespace App\Skills\Commands\RetireSkill;

use App\Bus\Contracts\CommandHandler;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;
use App\Skills\StoredSkillWrites;

final readonly class RetireSkillHandler implements CommandHandler
{
    public function __construct(private StoredSkillWrites $writes) {}

    public function handle(RetireSkillCommand $command): SkillRevisionResult
    {
        $skillId = $command->skill;

        $inputDigest = hash('sha256', "retire|{$skillId}|{$command->expectedRevision}");

        return $this->writes->once($command->requestId, $inputDigest, function () use ($command, $skillId) {
            $skill = Skill::findLockedVisible($skillId);
            $skill->assertWritableAt($command->expectedRevision);

            $skill->retireBy($this->writes->author());

            return SkillRevision::findCurrentOf($skill);
        });
    }
}
