<?php

declare(strict_types=1);

namespace App\Skills\Commands\RetireSkill;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;

/**
 * The owner retires a stored skill: no selection offers it again, and its revisions stay readable.
 *
 * @extends SkillCommand<SkillRevisionResult>
 */
#[HandledBy(RetireSkillHandler::class)]
#[Authorize(SkillPolicy::class, AccessType::RetireSkills, record: 'skill')]
final readonly class RetireSkillCommand extends SkillCommand
{
    public function __construct(
        public string $requestId,
        public string $skill,
        public int $expectedRevision,
    ) {}
}
