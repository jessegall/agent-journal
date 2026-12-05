<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Enums;

enum ToolOutcome: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Unknown = 'unknown';
}
