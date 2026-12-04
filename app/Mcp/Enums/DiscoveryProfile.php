<?php

declare(strict_types=1);

namespace App\Mcp\Enums;

enum DiscoveryProfile: string
{
    case Agent = 'agent';
    case WritingSubagent = 'writing-helper';
    case ReadOnlySubagent = 'read-only-helper';
    case ScriptEditor = 'script-editor';
}
