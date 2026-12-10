<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Enums;

/**
 * @deprecated
 */
enum CommandEffectType: string
{
    case Recovery = 'recovery';
    case StateChange = 'state_change';
    case AssignmentChange = 'assignment_change';
}
