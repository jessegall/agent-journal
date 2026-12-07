<?php

declare(strict_types=1);

namespace App\Skills\Commands\RestoreSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Models\Skill;
use App\Skills\StoredSkillWriter;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(Skill::class, new PredicateScope('visibleIn', SkillRecipient::ENVIRONMENT))]

final readonly class RestoreSkillHandler implements CommandHandler
{
    /**
     * @param  SkillResolver<Skill>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('skill'), Lock, Load('currentRevision')]
        private SkillResolver $skill,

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
        $skill = $this->skill->resolve();
        $skill->assertCurrentRevisionExists();
        $revision = $skill->currentRevision;
        $skill->assertWritableAt($revision, $command->expectedRevision);

        $restoredRevision = $skill->revisions()->atRevision($command->revision)->firstOrFail();

        $condition = $this->writes->checkedCondition($skill->key, $restoredRevision->draft);

        return $this->writes->restoreFrom(
            $skill,
            $restoredRevision,
            $condition,
            $this->writes->author(),
        );
    }
}
