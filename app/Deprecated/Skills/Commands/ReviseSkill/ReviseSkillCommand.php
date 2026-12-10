<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\ReviseSkill;

use App\Deprecated\Skills\Data\SkillRevisionResult;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\SkillCommand;

/**
 * A user saves a new revision of a stored skill, from a draft or from an earlier revision's content checked against
 * today's rules, against the revision they read; a save against an older one is refused and history stays.
 *
 * @extends SkillCommand<SkillRevisionResult>
 *
 * @deprecated
 */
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
