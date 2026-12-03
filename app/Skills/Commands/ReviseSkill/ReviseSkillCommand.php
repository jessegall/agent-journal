<?php

declare(strict_types=1);

namespace App\Skills\Commands\ReviseSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Skills\Data\SkillDraft;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Policies\SkillAuthoringPolicy;
use App\Support\Command;

/**
 * A user saves a new revision of a stored skill, against the revision they read; a save against an older one is
 * refused.
 *
 * @extends Command<SkillRevisionResult>
 */
#[Authorize(SkillAuthoringPolicy::class, AccessType::Edit)]
final readonly class ReviseSkillCommand extends Command
{
    public function __construct(
        public string $skill,
        public int $expectedRevision,
        public string $requestId,
        public SkillDraft $draft,
    ) {}
}
