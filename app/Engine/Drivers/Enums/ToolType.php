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
}
