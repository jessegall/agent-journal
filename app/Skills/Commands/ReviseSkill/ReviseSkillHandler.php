<?php

declare(strict_types=1);

namespace App\Skills\Commands\ReviseSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\Scopes\VisibleSkillScope;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\StoredSkillWriter;
use App\Support\Resolver\Attributes\Resolver;

final readonly class ReviseSkillHandler implements CommandHandler
{
    public function __construct(
        private StoredSkillWriter $writes,
        #[Resolver]
        private SkillResolver $skillResolver,
    ) {}

    public function handle(ReviseSkillCommand $command): SkillRevisionResult
    {
        $skillId = $command->skill;

        $inputDigest = hash('sha256', "{$skillId}|{$command->expectedRevision}|".$command->draft->digest());

        return $this->writes->once($command->requestId, $inputDigest, fn (): mixed => $this->reviseOnce($command, $skillId));
    }

    private function reviseOnce(ReviseSkillCommand $command, string $skillId): mixed
    {
        $skill = $this->skillResolver->withScope(new VisibleSkillScope($skillId))->locked()->one()->resolve();
        $revision = $skill->currentRevision()->firstOrFail();
        $skill->assertWritableAt($revision, $command->expectedRevision);
        $draft = $command->draft;

        $condition = $this->writes->checkedCondition($skill->key, $draft);

        return $this->writes->appendRevision(
            $skill,
            $draft,
            $condition,
            $this->writes->author(),
        );
    }
}
