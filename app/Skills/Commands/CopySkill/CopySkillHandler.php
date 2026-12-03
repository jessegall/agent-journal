<?php

declare(strict_types=1);

namespace App\Skills\Commands\CopySkill;

use App\Bus\Contracts\CommandHandler;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Data\SkillKey;
use App\Skills\Data\SkillOwner;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\Exceptions\SkillKeyTaken;
use App\Skills\Models\Skill;
use App\Skills\Repositories\Support\SkillContextReader;
use App\Skills\StoredSkillWrites;

final readonly class CopySkillHandler implements CommandHandler
{
    public function __construct(
        private StoredSkillWrites $writes,
        private SkillRepository $skills,
    ) {}

    public function handle(CopySkillCommand $command): SkillRevisionResult
    {
        $key = SkillKey::fromString($command->key);

        $inputDigest = hash('sha256', "copy|{$command->sourceKey}|{$key->key}");

        return $this->writes->once($command->requestId, $inputDigest, function () use ($key, $command) {
            if (! $key->isUserAuthored()) {
                throw SkillDeclarationInvalid::reservedKey(SkillOwner::STORED, $key->key);
            }

            if (Skill::isKeyTaken($key)) {
                throw SkillKeyTaken::for($key->key);
            }

            $source = $this->skills->find(SkillKey::fromString($command->sourceKey));
            $draft = $source->copyDraft();
            $author = $this->writes->author();

            $skill = Skill::create($key, $author, SkillContextReader::ENVIRONMENT);
            $condition = $this->writes->checkedCondition($key->key, $draft);

            return $this->writes->appendRevision(
                $skill,
                $draft,
                $condition,
                $author,
                $source->key->key,
                $source->rendered->digest,
            );
        });
    }
}
