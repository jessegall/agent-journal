<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\HandSessionSkills;

use App\Deprecated\Skills\SkillCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Hands a session the skills of the newest ready generation that its profile and context select; only claiming a
 * turn's start and registering a terminal session run it.
 *
 * @extends SkillCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class HandSessionSkillsCommand extends SkillCommand
{
    public function __construct(public string $sessionId) {}
}
