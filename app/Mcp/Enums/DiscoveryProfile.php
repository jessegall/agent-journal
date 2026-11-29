<?php

declare(strict_types=1);

namespace App\Mcp\Enums;

enum DiscoveryProfile: string
{
    case MainAgent = 'main-agent';
    case WritingSubagent = 'writing-helper';
    case ReadOnlySubagent = 'read-only-helper';
}
