<?php

declare(strict_types=1);

namespace App\Skills\Commands\RefreshRequestedSkills;

use App\Bus\Attributes\HandledBy;
use App\Skills\SkillCommand;

/**
 * Refreshes the skill catalogue when a change of a stored skill asked for it, and does nothing otherwise. Only the
 * queued publication after a skill change runs it.
 *
 * @extends SkillCommand<null>
 */
#[HandledBy(RefreshRequestedSkillsHandler::class)]
final readonly class RefreshRequestedSkillsCommand extends SkillCommand {}
