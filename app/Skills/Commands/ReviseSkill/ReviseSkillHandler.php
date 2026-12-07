<?php

declare(strict_types=1);

namespace App\Skills\Commands\ReviseSkill;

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

final readonly class ReviseSkillHandler implements CommandHandler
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

    public function handle(ReviseSkillCommand $command): SkillRevisionResult
    {
        $skillId = $command->skill;

        $inputDigest = hash('sha256', "{$skillId}|{$command->expectedRevision}|".$command->draft->digest());

        return $this->writes->once($command->requestId, $inputDigest, fn (): mixed => $this->reviseOnce($command, $skillId));
    }

    private function reviseOnce(ReviseSkillCommand $command, string $skillId): mixed
    {
        $skill = $this->skill->resolve();
        $skill->assertCurrentRevisionExists();
        $revision = $skill->currentRevision;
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
