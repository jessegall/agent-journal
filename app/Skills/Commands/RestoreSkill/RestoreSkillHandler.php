<?php

declare(strict_types=1);

namespace App\Skills\Commands\RestoreSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\Scopes\NumberedSkillRevisionScope;
use App\Resolvers\Skills\Scopes\VisibleSkillScope;
use App\Resolvers\Skills\SkillResolver;
use App\Resolvers\Skills\SkillRevisionResolver;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\StoredSkillWriter;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RestoreSkillHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SkillResolver $skill,

        #[Resolver]
        private SkillRevisionResolver $revision,

        // ----------[ Dependencies ]----------

        private StoredSkillWriter $writes,

    ) {}

    public function handle(RestoreSkillCommand $command): SkillRevisionResult
    {
        $skillId = $command->skill;

        $inputDigest = hash('sha256', "{$skillId}|{$command->revision}|{$command->expectedRevision}");

        return $this->writes->once($command->requestId, $inputDigest, fn (): mixed => $this->restoreOnce($command, $skillId));
    }

    private function restoreOnce(RestoreSkillCommand $command, string $skillId): mixed
    {
        $skill = $this->skill->withScope(new VisibleSkillScope($skillId))->locked()->one()->resolve();
        $revision = $skill->currentRevision()->firstOrFail();
        $skill->assertWritableAt($revision, $command->expectedRevision);

        $earlier = $this->revision->withScope(new NumberedSkillRevisionScope($skill, $command->revision))
            ->one()
            ->resolve();

        $condition = $this->writes->checkedCondition($skill->key, $earlier->draft);

        return $this->writes->restoreFrom(
            $skill,
            $earlier,
            $condition,
            $this->writes->author(),
        );
    }
}
