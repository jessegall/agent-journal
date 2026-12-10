<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Handover;

/**
 * The one line the owner runs on a machine: it fetches the script named by its one-time code and runs it.
 *
 * @deprecated
 */
final readonly class ScriptLine
{
    public static function for(string $address): string
    {
        return "curl -fsSL {$address} | sh";
    }
}
