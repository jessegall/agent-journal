<?php

declare(strict_types=1);

namespace App\Skills\Commands\CreateSkill;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Dtos\SkillKey;
use App\Skills\Dtos\SkillOwner;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\Exceptions\SkillKeyTaken;
use App\Skills\Models\Skill;
use App\Skills\StoredSkillWriter;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(Skill::class, new PredicateScope('withKey', new Bind('skillKey')))]

final readonly class CreateSkillHandler implements CommandHandler
{
    /**
     * @param  SkillResolver<Skill>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private SkillResolver $skill,

        // ----------[ Dependencies ]----------

        private StoredSkillWriter $writes,
        private SkillRepository $skills,

    ) {}

    public function handle(CreateSkillCommand $command): SkillRevisionResult
    {
        $key = $command->skillKey();

        $inputDigest = $this->inputDigest($command, $key);

        return $this->writes->once(
            $command->requestId,
            $inputDigest,
            fn (): mixed => $this->createOnce($key, $command),
        );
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

    private function createOnce(SkillKey $key, CreateSkillCommand $command): mixed
    {
        if (! $key->isUserAuthored()) {
            throw SkillDeclarationInvalid::reservedKey(SkillOwner::STORED, $key->key);
        }

        if ($this->skill->exists()) {
            throw SkillKeyTaken::for($key->key);
        }

        $author = $this->writes->author();
        $draft = $command->draft;

        if (! $this->hasSkillDraft($draft)) {
            return $this->copied($key, $author, (string) $command->sourceKey);
        }

        $condition = $this->writes->checkedCondition($key->key, $draft);
        $skill = Skill::create($key, $author, SkillRecipient::ENVIRONMENT);

        return $this->writes->appendRevision($skill, $draft, $condition, $author);
    }

    /**
     * The new skill as a snapshot of the source skill, which its first revision names.
     */
    private function copied(SkillKey $key, ActorReference $author, string $sourceKey): mixed
    {
        $source = $this->skills->find(SkillKey::fromString($sourceKey));
        $draft = $source->copyDraft();
        $skill = Skill::create($key, $author, SkillRecipient::ENVIRONMENT);
        $condition = $this->writes->checkedCondition($key->key, $draft);

        return $this->writes->appendRevision(
            $skill,
            $draft,
            $condition,
            $author,
            $source->key->key,
            $source->rendered->digest,
        );
    }

    /** @phpstan-assert-if-true SkillDraft $draft */
    private function hasSkillDraft(mixed $draft): bool
    {
        return $draft instanceof SkillDraft;
    }
}
