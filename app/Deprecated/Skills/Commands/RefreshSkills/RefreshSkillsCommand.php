<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\RefreshSkills;

use App\Deprecated\Skills\Data\RefreshResult;
use App\Deprecated\Skills\SkillCommand;

/**
 * The journal checks and renders the whole catalogue as one generation, reusing the previous one when nothing changed,
 * and records a publication intent for every running session whose selection changed. Only the system runs it.
 *
 * @extends SkillCommand<RefreshResult>
 *
 * @deprecated
 */
final readonly class RefreshSkillsCommand extends SkillCommand
{
}
