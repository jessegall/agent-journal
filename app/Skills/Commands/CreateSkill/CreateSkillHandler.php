<?php

declare(strict_types=1);

namespace App\Skills\Commands\CreateSkill;

use App\Bus\Contracts\CommandHandler;
use App\Models\Skills\Skill;
use App\Skills\Data\SkillKey;
use App\Skills\Data\SkillOwner;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\Exceptions\SkillKeyTaken;
use App\Skills\Resolvers\Support\SkillContextReader;
use App\Skills\StoredSkillWrites;

final readonly class CreateSkillHandler implements CommandHandler
{
    public function __construct(private StoredSkillWrites $writes) {}

    public function handle(CreateSkillCommand $command): SkillRevisionResult
    {
        $key = SkillKey::fromString($command->key);
        $draft = $command->draft;

        return $this->writes->once($command->requestId, hash(
            'sha256',
            $key->key.'|'.$draft->digest(),
        ), function () use ($key, $draft) {
            if (! $key->isUserAuthored()) {
                throw SkillDeclarationInvalid::reservedKey(SkillOwner::STORED, $key->key);
            }

            if (Skill::isKeyTaken($key)) {
                throw SkillKeyTaken::for($key->key);
            }

            $condition = $this->writes->checkedCondition($key->key, $draft);
            $author = $this->writes->author();

            return $this->writes->appendRevision(
                Skill::create($key, $author, SkillContextReader::ENVIRONMENT),
                $draft,
                $condition,
                $author,
            );
        });
    }
}
