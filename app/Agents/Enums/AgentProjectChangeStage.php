<?php

declare(strict_types=1);

namespace App\Agents\Enums;

enum AgentProjectChangeStage: string
{
    case Pending = 'pending';
    case Applied = 'applied';
    case Failed = 'failed';
    case Replaced = 'replaced';
    case Withdrawn = 'withdrawn';
}
