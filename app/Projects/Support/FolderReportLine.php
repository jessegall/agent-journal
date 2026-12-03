<?php

declare(strict_types=1);

namespace App\Projects\Support;

/**
 * The one line the owner runs in a folder to add it: it fetches the folder script named by its one-time code and
 * runs it.
 */
final readonly class FolderReportLine
{
    public static function for(string $scriptAddress): string
    {
        return "curl -fsSL {$scriptAddress} | sh";
    }
}
