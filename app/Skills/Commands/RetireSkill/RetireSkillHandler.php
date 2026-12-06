<?php

declare(strict_types=1);

namespace App\Skills\Commands\RetireSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\Scopes\CurrentSkillRevisionScope;
use App\Resolvers\Skills\Scopes\VisibleSkillScope;
use App\Resolvers\Skills\SkillResolver;
use App\Resolvers\Skills\SkillRevisionResolver;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\StoredSkillWrites;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RetireSkillHandler implements CommandHandler
{
    public function __construct(
        private StoredSkillWrites $writes,
        #[Resolver]
        private SkillResolver $skillResolver,
        #[Resolver]
        private SkillRevisionResolver $skillRevisionResolver,
    ) {}

    public function handle(RetireSkillCommand $command): SkillRevisionResult
    {
        $skillId = $command->skill;

        $inputDigest = hash('sha256', "retire|{$skillId}|{$command->expectedRevision}");

        return $this->writes->once($command->requestId, $inputDigest, fn (): mixed => $this->retireOnce($command, $skillId));
    }

    private function retireOnce(RetireSkillCommand $command, string $skillId): mixed
    {
        $skill = $this->skillResolver->withScope(new VisibleSkillScope($skillId))->locked()->one()->resolve();
        $skill->assertWritableAt($command->expectedRevision);

        $skill->retireBy($this->writes->author());

        return $this->skillRevisionResolver->withScope(new CurrentSkillRevisionScope($skill))->one()->resolve();
    }
}
