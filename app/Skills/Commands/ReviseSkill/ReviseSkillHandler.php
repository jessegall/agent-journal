<?php

declare(strict_types=1);

namespace App\Skills\Commands\ReviseSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillDraft;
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
        $inputDigest = $this->inputDigest($command);

        return $this->writes->once($command->requestId, $inputDigest, fn (): mixed => $this->reviseOnce($command));
    }

    /**
     * What a retry of the same request must repeat: the skill, the revision read, and the draft or the revision
     * restored.
     */
    private function inputDigest(ReviseSkillCommand $command): string
    {
        if ($this->hasSkillDraft($command)) {
            return hash('sha256', "{$command->skill}|{$command->expectedRevision}|".$command->draft->digest());
        }

        return hash('sha256', "{$command->skill}|{$command->fromRevision}|{$command->expectedRevision}");
    }

    private function reviseOnce(ReviseSkillCommand $command): mixed
    {
        $skill = $this->skill->resolve();
        $skill->assertHasRevision();
        $skill->assertWritableAt($skill->currentRevision, $command->expectedRevision);
        $author = $this->writes->author();

        if ($this->hasSkillDraft($command)) {
            $condition = $this->writes->checkedCondition($skill->key, $command->draft);

            return $this->writes->appendRevision($skill, $command->draft, $condition, $author);
        }

        $restored = $skill->revisions()->atRevision((int) $command->fromRevision)->firstOrFail();
        $condition = $this->writes->checkedCondition($skill->key, $restored->draft);

        return $this->writes->restoreFrom($skill, $restored, $condition, $author);
    }

    private function hasSkillDraft(\App\Skills\Commands\ReviseSkill\ReviseSkillCommand $command): bool
    {
        return $command->draft instanceof SkillDraft;
    }
}
