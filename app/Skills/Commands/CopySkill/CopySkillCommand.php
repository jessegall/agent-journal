<?php

declare(strict_types=1);

namespace App\Skills\Commands\CopySkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillKey;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;

/**
 * A user copies a skill they may read, shipped or stored, into a new stored skill under a user- key: the copied text
 * is a snapshot with its source key and digest, never a live include.
 *
 * @extends SkillCommand<SkillRevisionResult>
 */
#[Authorize(SkillPolicy::class, AccessType::CreateSkills)]
final readonly class CopySkillCommand extends SkillCommand
{
    public function __construct(
        public string $requestId,
        public string $sourceKey,
        public string $key,
    ) {}

    /**
     * The key the new skill takes.
     */
    public function skillKey(): SkillKey
    {
        return SkillKey::fromString($this->key);
    }
}
