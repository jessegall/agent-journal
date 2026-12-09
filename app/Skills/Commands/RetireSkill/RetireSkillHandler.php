<?php

declare(strict_types=1);

namespace App\Skills\Commands\RetireSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\CanonicalRenderer;
use App\Skills\Commands\Support\WritesStoredSkills;
use App\Skills\ConditionTree;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Models\Skill;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\FixedValue;

final readonly class RetireSkillHandler implements CommandHandler
{
    use WritesStoredSkills;

    /**
     * @param  SkillResolver<Skill>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('skill'), Lock, Load('currentRevision')]
        #[Scoped(SkillResolver::VISIBLE_IN, new FixedValue(SkillRecipient::ENVIRONMENT))]
        private SkillResolver $skill,

        // ----------[ Dependencies ]----------

        private ConditionTree $conditions,
        private CanonicalRenderer $renderer,

    ) {}

    public function handle(RetireSkillCommand $command): SkillRevisionResult
    {
        $skillId = $command->skill;

        $inputDigest = hash('sha256', "retire|{$skillId}|{$command->expectedRevision}");

        return $this->once(
            $command->actor(),
            $command->requestId,
            $inputDigest,
            fn (): mixed => $this->retireOnce($command, $skillId),
        );
    }

    private function retireOnce(RetireSkillCommand $command, string $skillId): mixed
    {
        $skill = $this->skill->resolve();
        $skill->assertHasRevision();
        $revision = $skill->currentRevision;
        $skill->assertWritableAt($revision, $command->expectedRevision);

        $skill->retire($revision);

        return $revision;
    }
}
