<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * What a hook does to the tool call the agent's activity line names.
 *
 * @deprecated
 */
enum RunningToolStep: string
{
    case Start = 'start';
    case Finish = 'finish';
    case Clear = 'clear';
}
