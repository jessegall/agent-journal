<?php

declare(strict_types=1);

namespace App\Agents\Enums;

enum AgentProjectOutcome: string
{
    case Applied = 'applied';
    case Pending = 'pending';
    case Withdrawn = 'withdrawn';
}
