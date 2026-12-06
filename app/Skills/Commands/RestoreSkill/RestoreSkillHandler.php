<?php

declare(strict_types=1);

namespace App\Skills\Commands\RestoreSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\Scopes\NumberedSkillRevisionScope;
use App\Resolvers\Skills\Scopes\VisibleSkillScope;
use App\Resolvers\Skills\SkillResolver;
use App\Resolvers\Skills\SkillRevisionResolver;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\StoredSkillWrites;

final readonly class RestoreSkillHandler implements CommandHandler
{
    public function __construct(private StoredSkillWrites $writes) {}

    public function handle(RestoreSkillCommand $command): SkillRevisionResult
    {
        $skillId = $command->skill;

        $inputDigest = hash('sha256', "{$skillId}|{$command->revision}|{$command->expectedRevision}");

        return $this->writes->once($command->requestId, $inputDigest, function () use ($command, $skillId) {
            $skill = SkillResolver::withScope(new VisibleSkillScope($skillId))->locked()->one()->resolve();
            $skill->assertWritableAt($command->expectedRevision);

            $earlier = SkillRevisionResolver::withScope(new NumberedSkillRevisionScope($skill, $command->revision))
                ->one()
                ->resolve();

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
