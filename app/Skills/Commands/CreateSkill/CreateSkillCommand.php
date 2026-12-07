<?php

declare(strict_types=1);

namespace App\Skills\Commands\CreateSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Dtos\SkillKey;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;

/**
 * A user stores a new skill under a user- key; its first revision is the draft, or a snapshot of a skill they may
 * read, with its source key and digest, never a live include. A retry under the same request id answers the same
 * result.
 *
 * @extends SkillCommand<SkillRevisionResult>
 */
#[HandledBy(CreateSkillHandler::class)]
#[Authorize(SkillPolicy::class, AccessType::CreateSkills)]
final readonly class CreateSkillCommand extends SkillCommand
{
    public function __construct(
        public string $requestId,
        public string $key,
        public SkillDraft|null $draft = null,
        public string|null $sourceKey = null,
    ) {}

    /**
     * The key the new skill takes.
     */
    public function skillKey(): SkillKey
    {
        return SkillKey::fromString($this->key);
    }
}
