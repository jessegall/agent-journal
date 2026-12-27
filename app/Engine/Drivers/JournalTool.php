<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use Illuminate\Support\Str;

/**
 * How an agent's driver names a tool of the journal: the journal's prefix, then the tool's own name.
 */
final class JournalTool
{
    private const string PREFIX = 'mcp__journal__';

    /**
     * Whether the name is one of the journal's own tools.
     */
    public static function isNamed(string $toolName): bool
    {
        return str_starts_with($toolName, self::PREFIX);
    }

    /**
     * The tool's own name, without the journal's prefix: messages_create. Any other tool keeps its name.
     */
    public static function nameOf(string $toolName): string
    {
        return Str::chopStart($toolName, self::PREFIX);
    }

    /**
     * The name a hook gives the journal's tool with this name of its own.
     */
    public static function hookNameOf(string $name): string
    {
        return Str::start($name, self::PREFIX);
    }
}
