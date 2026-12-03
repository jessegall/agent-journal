<?php

declare(strict_types=1);

namespace App\Skills\Commands\CreateSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Skills\Data\SkillDraft;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Policies\SkillAuthoringPolicy;
use App\Support\Command;

/**
 * A user stores a new skill under a user- key; its first revision is the draft. A retry under the same request id
 * answers the same result.
 *
 * @extends Command<SkillRevisionResult>
 */
#[Authorize(SkillAuthoringPolicy::class, AccessType::Create)]
final readonly class CreateSkillCommand extends Command
{
    public function __construct(
        public string $key,
        public string $requestId,
        public SkillDraft $draft,
    ) {}
}
