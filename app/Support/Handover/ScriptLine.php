<?php

declare(strict_types=1);

namespace App\Support\Handover;

/**
 * The one line the owner runs on a computer: it fetches the script named by its one-time code and runs it.
 */
final readonly class ScriptLine
{
    public static function for(string $scriptAddress): string
    {
        return "curl -fsSL {$scriptAddress} | sh";
    }
}
