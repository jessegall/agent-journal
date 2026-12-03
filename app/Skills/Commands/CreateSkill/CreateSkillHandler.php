<?php

declare(strict_types=1);

namespace App\Skills\Commands\CreateSkill;

use App\Bus\Contracts\CommandHandler;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillKey;
use App\Skills\Dtos\SkillOwner;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\Exceptions\SkillKeyTaken;
use App\Skills\Models\Skill;
use App\Skills\Repositories\Support\SkillContextReader;
use App\Skills\StoredSkillWrites;

final readonly class CreateSkillHandler implements CommandHandler
{
    public function __construct(private StoredSkillWrites $writes) {}

    public function handle(CreateSkillCommand $command): SkillRevisionResult
    {
        $key = SkillKey::fromString($command->key);
        $draft = $command->draft;

        $inputDigest = hash('sha256', $key->key.'|'.$draft->digest());

        return $this->writes->once($command->requestId, $inputDigest, function () use ($key, $draft) {
            if (! $key->isUserAuthored()) {
                throw SkillDeclarationInvalid::reservedKey(SkillOwner::STORED, $key->key);
            }

            if (Skill::isKeyTaken($key)) {
                throw SkillKeyTaken::for($key->key);
            }

            $condition = $this->writes->checkedCondition($key->key, $draft);
            $author = $this->writes->author();

            $skill = Skill::create($key, $author, SkillContextReader::ENVIRONMENT);

            return $this->writes->appendRevision(
                $skill,
                $draft,
                $condition,
                $author,
            );
        });
    }
}
