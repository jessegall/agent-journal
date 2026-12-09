<?php

declare(strict_types=1);

namespace App\Skills\Commands\ReviseSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\CanonicalRenderer;
use App\Skills\Commands\Support\WritesStoredSkills;
use App\Skills\ConditionTree;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Models\Skill;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\FixedValue;

final readonly class ReviseSkillHandler implements CommandHandler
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

    public function handle(ReviseSkillCommand $command): SkillRevisionResult
    {
        $inputDigest = $this->inputDigest($command);

        return $this->once(
            $command->actor(),
            $command->requestId,
            $inputDigest,
            fn (): mixed => $this->reviseOnce($command),
        );
    }

    /**
     * What a retry of the same request must repeat: the skill, the revision read, and the draft or the revision
     * restored.
     */
    private function inputDigest(ReviseSkillCommand $command): string
    {
        $draft = $command->draft;
        $skillKey = $command->skill;
        $expectedRevision = $command->expectedRevision;

        if ($this->hasSkillDraft($draft)) {
            $draftInput = "{$skillKey}|{$expectedRevision}|{$draft->digest()}";

            return hash('sha256', $draftInput);
        }

        $restoreInput = "{$skillKey}|{$command->fromRevision}|{$expectedRevision}";

        return hash('sha256', $restoreInput);
    }

    private function reviseOnce(ReviseSkillCommand $command): mixed
    {
        $skill = $this->skill->resolve();
        $skillKey = $skill->key;
        $draft = $command->draft;
        $skill->assertHasRevision();
        $skill->assertWritableAt($skill->currentRevision, $command->expectedRevision);
        $author = $command->actor();

        if ($this->hasSkillDraft($draft)) {
            $condition = $this->checkedCondition($skillKey, $draft);

            return $this->appendRevision($skill, $draft, $condition, $author);
        }

        $restored = $skill->revisions()->atRevision((int) $command->fromRevision)->firstOrFail();
        $condition = $this->checkedCondition($skillKey, $restored->draft);

        return $this->restoreFrom($skill, $restored, $condition, $author);
    }

    /** @phpstan-assert-if-true SkillDraft $draft */
    private function hasSkillDraft(mixed $draft): bool
    {
        return $draft instanceof SkillDraft;
    }
}
