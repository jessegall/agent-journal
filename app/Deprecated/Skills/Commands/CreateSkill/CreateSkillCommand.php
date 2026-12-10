<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\CreateSkill;

use App\Deprecated\Skills\Data\SkillRevisionResult;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\SkillCommand;

/**
 * A user stores a new skill under a user- key; its first revision is the draft, or a snapshot of a skill they may
 * read, with its source key and digest, never a live include. A retry under the same request id answers the same
 * result.
 *
 * @extends SkillCommand<SkillRevisionResult>
 *
 * @deprecated
 */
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
