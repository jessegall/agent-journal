<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\RetireSkill;

use App\Deprecated\Skills\Data\SkillRevisionResult;
use App\Deprecated\Skills\SkillCommand;

/**
 * The owner retires a stored skill: no selection offers it again, and its revisions stay readable.
 *
 * @extends SkillCommand<SkillRevisionResult>
 *
 * @deprecated
 */
final readonly class RetireSkillCommand extends SkillCommand
{
    public function __construct(
        public string $requestId,
        public string $skill,
        public int $expectedRevision,
    ) {}
}
