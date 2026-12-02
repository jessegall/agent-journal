<?php

declare(strict_types=1);

namespace App\States\Engine\Enums;

enum CommandEffectType: string
{
    case Recovery = 'recovery';
    case StateChange = 'state_change';
    case AssignmentChange = 'assignment_change';
}
