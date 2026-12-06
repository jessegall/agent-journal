<?php

declare(strict_types=1);

namespace App\Skills\Commands\ReviseSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\Scopes\VisibleSkillScope;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\StoredSkillWrites;

final readonly class ReviseSkillHandler implements CommandHandler
{
    public function __construct(private StoredSkillWrites $writes) {}

    public function handle(ReviseSkillCommand $command): SkillRevisionResult
    {
        $skillId = $command->skill;

        $inputDigest = hash('sha256', "{$skillId}|{$command->expectedRevision}|".$command->draft->digest());

        return $this->writes->once($command->requestId, $inputDigest, function () use ($command, $skillId) {
            $skill = SkillResolver::withScope(new VisibleSkillScope($skillId))->locked()->one()->resolve();
            $skill->assertWritableAt($command->expectedRevision);
            $draft = $command->draft;

            $condition = $this->writes->checkedCondition($skill->key, $draft);

            return $this->writes->appendRevision(
                $skill,
                $draft,
                $condition,
                $this->writes->author(),
            );
        });
    }
}
