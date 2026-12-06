<?php

declare(strict_types=1);

namespace App\Mcp\Enums;

use App\Profiles\BuiltInAuthorizations;

/**
 * The built-in profile bases the tool contract is written for.
 */
enum DiscoveryProfile: string
{
    case Agent = 'agent';
    case WritingSubagent = 'writing-subagent';
    case ReadOnlySubagent = 'read-only-subagent';
    case ScriptEditor = 'script-editor';

    /**
     * The tool classes the base's built-in authorization lists, none for a base that sees every tool.
     *
     * @return list<class-string>|null
     */
    public function toolClasses(): array|null
    {
        return match ($this) {
            self::ScriptEditor => BuiltInAuthorizations::SCRIPT_EDITOR_TOOLS,
            default => null,
        };
    }
}
