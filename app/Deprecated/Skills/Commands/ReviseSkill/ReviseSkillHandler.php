<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\ReviseSkill;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Skills\SkillResolver;
use App\Deprecated\Skills\CanonicalRenderer;
use App\Deprecated\Skills\Commands\AppendSkillRevision\AppendSkillRevisionCommand;
use App\Deprecated\Skills\Commands\RecordSkillRequest\RecordSkillRequestCommand;
use App\Deprecated\Skills\Commands\Support\WritesStoredSkills;
use App\Deprecated\Skills\ConditionTree;
use App\Deprecated\Skills\Data\SkillRevisionResult;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Models\Skill;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Skills\Commands\ReviseSkill\ReviseSkillCommand;

/**
 * @deprecated
 */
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

        #[Lock, Load('currentRevision')]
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

        $skill = $this->skill->visibleIn('main')->byId($command->skill)->resolve();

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
