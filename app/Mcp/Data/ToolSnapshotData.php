<?php

declare(strict_types=1);

namespace App\Mcp\Data;

use App\Engine\Data\JournalData;

/**
 * The tools an agent can call at one moment, with the version of the whole list and of each tool in it.
 */
final class ToolSnapshotData extends JournalData
{
    /**
     * @param  string  $version  a short text that changes with anything an agent reads about a tool
     * @param  array<string, string>  $toolVersions  the same for each tool, by its name
     * @param  array<string, ToolDescriptionData>  $descriptions  by the name of the tool
     */
    public function __construct(
        public readonly string $version,
        public readonly array $toolVersions,
        public readonly array $descriptions,
    ) {}
}
