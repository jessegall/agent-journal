<?php

declare(strict_types=1);

namespace App\Skills\Commands\RestoreSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;

/**
 * A user restores an earlier revision's content as a new revision, checked against today's rules; history stays.
 *
 * @extends SkillCommand<SkillRevisionResult>
 */
#[Authorize(SkillPolicy::class, AccessType::EditSkills)]
final readonly class RestoreSkillCommand extends SkillCommand
{
    public function __construct(
        public string $skill,
        public int $revision,
        public int $expectedRevision,
        public string $requestId,
    ) {}
}
