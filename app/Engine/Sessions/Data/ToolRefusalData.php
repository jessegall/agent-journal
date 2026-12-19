<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\CommandData;

/**
 * A journal tool that refused its call in a run: the tool's name and the reason it gave.
 */
final class ToolRefusalData extends CommandData
{
    public function __construct(
        public readonly string $toolName,
        public readonly string $reason,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $toolName, string $reason): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
