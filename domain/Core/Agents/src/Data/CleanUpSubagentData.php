<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;

/**
 * What may be lost when a subagent is cleaned up.
 */
final class CleanUpSubagentData extends CommandData
{
    /**
     * @param  list<string>  $lostFiles  the loose files that may be lost
     */
    public function __construct(public readonly array $lostFiles = []) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<string>  $lostFiles
     * @return static
     */
    public static function new(array $lostFiles = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
