<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * Which of an agent's dispatch rights an owner sets: journal subagents, or its driver's own subagents.
 *
 * @deprecated
 */
enum DispatchSetting: string
{
    case Journal = 'journal';
    case Native = 'native';
}
