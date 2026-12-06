<?php

declare(strict_types=1);

namespace App\Skills\Commands\ReviseSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;

/**
 * A user saves a new revision of a stored skill, against the revision they read; a save against an older one is
 * refused.
 *
 * @extends SkillCommand<SkillRevisionResult>
 */
#[Authorize(SkillPolicy::class, AccessType::EditSkills)]
final readonly class ReviseSkillCommand extends SkillCommand
{
    public function __construct(
        public string $skill,
        public int $expectedRevision,
        public string $requestId,
        public SkillDraft $draft,
    ) {}
}
