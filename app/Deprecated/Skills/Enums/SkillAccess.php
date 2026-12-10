<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Enums;

/**
 * What a profile's agents get of a skill: nothing, the skill to load when they want it, or the skill they must load at
 * the start of a session.
 *
 * @deprecated
 */
enum SkillAccess: string
{
    case None = 'none';
    case Access = 'access';
    case Mandatory = 'mandatory';
}
