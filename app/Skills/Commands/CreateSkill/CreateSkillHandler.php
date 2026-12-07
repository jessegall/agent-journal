<?php

declare(strict_types=1);

namespace App\Skills\Commands\CreateSkill;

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
        if ($this->hasSkillDraft($command)) {
            return hash('sha256', $key->key.'|'.$command->draft->digest());
        }

        return hash('sha256', "copy|{$command->sourceKey}|{$key->key}");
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

        if ($this->hasSkillDraft($command)) {
            $condition = $this->writes->checkedCondition($key->key, $command->draft);
            $skill = Skill::create($key, $author, SkillRecipient::ENVIRONMENT);

            return $this->writes->appendRevision($skill, $command->draft, $condition, $author);
        }

        $source = $this->skills->find(SkillKey::fromString((string) $command->sourceKey));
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

    private function hasSkillDraft(\App\Skills\Commands\CreateSkill\CreateSkillCommand $command): bool
    {
        return $command->draft instanceof SkillDraft;
    }
}
