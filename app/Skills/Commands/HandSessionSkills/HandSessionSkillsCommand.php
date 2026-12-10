<?php

declare(strict_types=1);

namespace App\Skills\Commands\HandSessionSkills;

use App\Skills\SkillCommand;
use App\Support\Data\RecordIdentity;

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
