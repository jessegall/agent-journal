<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * What an origin sends an agent about its delegated job.
 */
enum SubagentOriginType: string
{
    case Brief = 'brief';
    case Clarification = 'clarification';
    case Outcome = 'outcome';
    case Release = 'release';
}
