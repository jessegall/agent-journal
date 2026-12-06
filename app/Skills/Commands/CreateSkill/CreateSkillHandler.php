<?php

declare(strict_types=1);

namespace App\Skills\Commands\CreateSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Dtos\SkillKey;
use App\Skills\Dtos\SkillOwner;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\Exceptions\SkillKeyTaken;
use App\Skills\Models\Skill;
use App\Skills\StoredSkillWriter;
use App\Support\Resolver\Attributes\Resolver;

final readonly class CreateSkillHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SkillResolver $skill,

        // ----------[ Dependencies ]----------

        private StoredSkillWriter $writes,

    ) {}

    public function handle(CreateSkillCommand $command): SkillRevisionResult
    {
        $key = SkillKey::fromString($command->key);
        $draft = $command->draft;

        $inputDigest = hash('sha256', $key->key.'|'.$draft->digest());

        return $this->writes->once($command->requestId, $inputDigest, fn (): mixed => $this->createOnce($key, $draft));
    }

    private function createOnce(SkillKey $key, SkillDraft $draft): mixed
    {
        if (! $key->isUserAuthored()) {
            throw SkillDeclarationInvalid::reservedKey(SkillOwner::STORED, $key->key);
        }

        if ($this->skill->isKeyTaken($key)->resolve()) {
            throw SkillKeyTaken::for($key->key);
        }

        $condition = $this->writes->checkedCondition($key->key, $draft);
        $author = $this->writes->author();

        $skill = Skill::create($key, $author, SkillRecipient::ENVIRONMENT);

        return $this->writes->appendRevision(
            $skill,
            $draft,
            $condition,
            $author,
        );
    }
}
