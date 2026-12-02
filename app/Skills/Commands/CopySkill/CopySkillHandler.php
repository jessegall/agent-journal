<?php

declare(strict_types=1);

namespace App\Skills\Commands\CopySkill;

use App\Bus\Contracts\CommandHandler;
use App\Models\Skills\Skill;
use App\Skills\Contracts\SkillResolver;
use App\Skills\Data\SkillKey;
use App\Skills\Data\SkillOwner;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\Exceptions\SkillKeyTaken;
use App\Skills\Resolvers\Support\SkillContextReader;
use App\Skills\StoredSkillWrites;

final readonly class CopySkillHandler implements CommandHandler
{
    public function __construct(
        private StoredSkillWrites $writes,
        private SkillResolver $skills,
    ) {}

    public function handle(CopySkillCommand $command): SkillRevisionResult
    {
        $key = SkillKey::fromString($command->key);

        return $this->writes->once($command->requestId, hash(
            'sha256',
            "copy|{$command->sourceKey}|{$key->key}",
        ), function () use ($key, $command) {
            if (! $key->isUserAuthored()) {
                throw SkillDeclarationInvalid::reservedKey(SkillOwner::STORED, $key->key);
            }

            if (Skill::isKeyTaken($key)) {
                throw SkillKeyTaken::for($key->key);
            }

            $source = $this->skills->find(SkillKey::fromString($command->sourceKey));
            $draft = $source->copyDraft();
            $author = $this->writes->author();

            return $this->writes->appendRevision(
                Skill::create($key, $author, SkillContextReader::ENVIRONMENT),
                $draft,
                $this->writes->checkedCondition($key->key, $draft),
                $author,
                $source->key->key,
                $source->rendered->digest,
            );
        });
    }
}
