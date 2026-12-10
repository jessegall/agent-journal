<?php

declare(strict_types=1);

namespace App\Skills\Commands\ReviseSkill;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\CanonicalRenderer;
use App\Skills\Commands\AppendSkillRevision\AppendSkillRevisionCommand;
use App\Skills\Commands\RecordSkillRequest\RecordSkillRequestCommand;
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
use Generator;

#[Atomic]
final readonly class ReviseSkillHandler implements CommandHandler
{
    use InteractsWithBus;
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

    /**
     * @return Generator<int, AppendSkillRevisionCommand|RecordSkillRequestCommand, mixed, SkillRevisionResult>
     */
    public function handle(ReviseSkillCommand $command): Generator
    {
        $author = $command->actor();
        $requestId = $command->requestId;

        $inputDigest = $this->inputDigest($command);
        $repeated = $this->repeatedResult($author, $requestId, $inputDigest);

        if ($repeated->isDefined()) {
            return $repeated->get();
        }

        $skill = $this->skill->resolve();

        $append = $this->nextRevision($skill, $command);

        $written = yield from $this->childResult($append);
        yield new RecordSkillRequestCommand(
            $skill->id,
            $written->id,
            author: $author,
            requestId: $requestId,
            inputDigest: $inputDigest,
        );

        return $this->revisionResultOf($skill->revisions()->findOrFail($written->id), $requestId);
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

    /**
     * The revision the request writes: the draft given, or an earlier revision's content restored with its source, its
     * condition checked again today.
     */
    private function nextRevision(Skill $skill, ReviseSkillCommand $command): AppendSkillRevisionCommand
    {
        $skillKey = $skill->key;
        $draft = $command->draft;
        $skill->assertHasRevision();
        $skill->assertWritableAt($skill->currentRevision, $command->expectedRevision);
        $author = $command->actor();

        if ($this->hasSkillDraft($draft)) {
            $this->assertDraftRenders($skillKey, $draft);

            return new AppendSkillRevisionCommand($skill->id, $draft, $author);
        }

        $restored = $skill->revisions()->atRevision((int) $command->fromRevision)->firstOrFail();
        $this->assertDraftRenders($skillKey, $restored->draft);

        return new AppendSkillRevisionCommand(
            $skill->id,
            $restored->draft,
            $author,
            $restored->source_key,
            $restored->source_digest,
        );
    }

    /** @phpstan-assert-if-true SkillDraft $draft */
    private function hasSkillDraft(mixed $draft): bool
    {
        return $draft instanceof SkillDraft;
    }
}
