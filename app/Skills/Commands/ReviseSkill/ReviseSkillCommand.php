<?php

declare(strict_types=1);

namespace App\Skills\Commands\ReviseSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;

/**
 * A user saves a new revision of a stored skill, from a draft or from an earlier revision's content checked against
 * today's rules, against the revision they read; a save against an older one is refused and history stays.
 *
 * @extends SkillCommand<SkillRevisionResult>
 */
#[HandledBy(ReviseSkillHandler::class)]
#[Authorize(SkillPolicy::class, AccessType::EditSkills)]
final readonly class ReviseSkillCommand extends SkillCommand
{
    public function __construct(
        public string $requestId,
        public string $skill,
        public int $expectedRevision,
        public SkillDraft|null $draft = null,
        public int|null $fromRevision = null,
    ) {}
}
