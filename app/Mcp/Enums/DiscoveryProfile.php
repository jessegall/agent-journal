<?php

declare(strict_types=1);

namespace App\Mcp\Enums;


/**
 * The built-in profile bases the tool contract is written for.
 */
enum DiscoveryProfile: string
{
    case Agent = 'agent';
    case WritingSubagent = 'writing-subagent';
    case ReadOnlySubagent = 'read-only-subagent';
    case ScriptEditor = 'script-editor';
}
