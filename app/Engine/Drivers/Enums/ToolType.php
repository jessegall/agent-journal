<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

/**
 * What a tool an agent calls does, as its driver declares it: only reads, writes files, runs a shell command (which may
 * do either), is one of the journal's own tools, or something else.
 */
enum ToolType: string
{
    case Read = 'read';
    case Write = 'write';
    case Shell = 'shell';
    case Journal = 'journal';
    case Subagent = 'subagent';
    case Other = 'other';

    /**
     * The tools of the type in words, as a sentence names them.
     */
    public function label(): string
    {
        return match ($this) {
            self::Read => 'reading',
            self::Write => 'editing files',
            self::Shell => 'the shell',
            self::Journal => "the journal's tools",
            self::Subagent => 'subagents',
            self::Other => 'other tools',
        };
    }

    /**
     * Whether a state that counts tool uses lets this tool through uncounted: reading and the journal's own tools.
     */
    public function isAlwaysAllowed(): bool
    {
        return match ($this) {
            self::Read, self::Journal => true,
            self::Write, self::Shell, self::Subagent, self::Other => false,
        };
    }
}
