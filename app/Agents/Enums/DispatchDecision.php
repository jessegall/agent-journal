<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * What the owner decided on a subagent a parent asked for on another project.
 */
enum DispatchDecision: string
{
    case Approved = 'approved';
    case Declined = 'declined';
}
