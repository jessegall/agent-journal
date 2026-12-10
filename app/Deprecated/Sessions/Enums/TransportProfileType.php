<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

/**
 * @deprecated
 */
enum TransportProfileType: string
{
    case Mcp = 'mcp';
    case Cli = 'cli';
}
