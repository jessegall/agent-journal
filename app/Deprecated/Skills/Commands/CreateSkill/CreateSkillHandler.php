<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\CreateSkill;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Skills\SkillResolver;
use App\Deprecated\Skills\CanonicalRenderer;
use App\Deprecated\Skills\Commands\AppendSkillRevision\AppendSkillRevisionCommand;
use App\Deprecated\Skills\Commands\RecordSkillRequest\RecordSkillRequestCommand;
use App\Deprecated\Skills\Commands\Support\WritesStoredSkills;
use App\Deprecated\Skills\ConditionTree;
use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Data\SkillRevisionResult;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Dtos\SkillOwner;
use App\Deprecated\Skills\Exceptions\SkillDeclarationInvalid;
use App\Deprecated\Skills\Exceptions\SkillKeyTaken;
use App\Deprecated\Skills\Models\Skill;
use Generator;
use App\Deprecated\Skills\Commands\CreateSkill\CreateSkillCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class CreateSkillHandler implements CommandHandler
{
    use InteractsWithBus;
    use WritesStoredSkills;

    /**
     * @param  SkillResolver<Skill>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private SkillResolver $skill,

        // ----------[ Dependencies ]----------

        private ConditionTree $conditions,
        private CanonicalRenderer $renderer,
        private SkillCatalogue $skills,

    ) {}

    /**
     * @return Generator<int, AppendSkillRevisionCommand|RecordSkillRequestCommand, mixed, SkillRevisionResult>
     */
    public function handle(CreateSkillCommand $command): Generator
    {
        $key = $command->skillKey();
        $author = $command->actor();
        $requestId = $command->requestId;

        $inputDigest = $this->inputDigest($command, $key);
        $repeated = $this->repeatedResult($author, $requestId, $inputDigest);

        if ($repeated->isDefined()) {
            return $repeated->get();
        }

        $this->assertKeyFree($key);

        $append = $this->firstRevision($key, $command);

        $created = yield from $this->childResult($append);
        yield new RecordSkillRequestCommand(
            $append->skillId,
            $created->id,
            author: $author,
            requestId: $requestId,
            inputDigest: $inputDigest,
        );

        $revision = SkillResolver::one($append->skillId)->resolve()->revisions()->findOrFail($created->id);

        return $this->revisionResultOf($revision, $requestId);
    }

    /**
     * What a retry of the same request must repeat: the key, and the draft or the skill copied.
     */
    private function inputDigest(CreateSkillCommand $command, SkillKey $key): string
    {
        $draft = $command->draft;

        if ($this->hasSkillDraft($draft)) {
            $draftInput = "{$key->key}|{$draft->digest()}";

            return hash('sha256', $draftInput);
        }

        $copyInput = "copy|{$command->sourceKey}|{$key->key}";

        return hash('sha256', $copyInput);
    }

    /**
     * @throws SkillDeclarationInvalid when the key is reserved for shipped skills
     * @throws SkillKeyTaken
     */
    private function assertKeyFree(SkillKey $key): void
    {
        if (! $key->isUserAuthored()) {
            throw SkillDeclarationInvalid::reservedKey(SkillOwner::STORED, $key->key);
        }

        if ($this->skill->withKey($key)->exists()) {
            throw SkillKeyTaken::for($key->key);
        }
    }

    /**
     * Makes the skill for the whole environment.
     */
    private function environmentSkill(SkillKey $key, ActorReference $author): Skill
    {
        return Skill::create($key, $author, SkillRecipient::ENVIRONMENT);
    }

    /**
     * Makes the skill and names its first revision: the draft given, or a snapshot of the source skill a copy names.
     */
    private function firstRevision(SkillKey $key, CreateSkillCommand $command): AppendSkillRevisionCommand
    {
        $author = $command->actor();
        $draft = $command->draft;

        if ($this->hasSkillDraft($draft)) {
            $this->assertDraftRenders($key->key, $draft);
            $skill = $this->environmentSkill($key, $author);

            return new AppendSkillRevisionCommand($skill->id, $draft, $author);
        }

        $source = $this->skills->find(SkillKey::fromString((string) $command->sourceKey));
        $copy = $source->copyDraft();
        $this->assertDraftRenders($key->key, $copy);
        $skill = $this->environmentSkill($key, $author);

        return new AppendSkillRevisionCommand($skill->id, $copy, $author, $source->key->key, $source->rendered->digest);
    }

    /** @phpstan-assert-if-true SkillDraft $draft */
    private function hasSkillDraft(mixed $draft): bool
    {
        return $draft instanceof SkillDraft;
    }
}
