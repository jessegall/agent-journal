<?php

declare(strict_types=1);

namespace App\Skills\Commands\CopySkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\SkillRevisionResult;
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

final readonly class CopySkillHandler implements CommandHandler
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

    public function handle(CopySkillCommand $command): SkillRevisionResult
    {
        $key = $command->skillKey();

        $inputDigest = hash('sha256', "copy|{$command->sourceKey}|{$key->key}");

        return $this->writes->once($command->requestId, $inputDigest, fn (): mixed => $this->copyOnce($key, $command));
    }

    private function copyOnce(SkillKey $key, CopySkillCommand $command): mixed
    {
        if (! $key->isUserAuthored()) {
            throw SkillDeclarationInvalid::reservedKey(SkillOwner::STORED, $key->key);
        }

        if ($this->skill->exists()) {
            throw SkillKeyTaken::for($key->key);
        }

        $source = $this->skills->find(SkillKey::fromString($command->sourceKey));
        $draft = $source->copyDraft();
        $author = $this->writes->author();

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
}
