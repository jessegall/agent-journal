<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;
use App\Engine\Shell\Enums\ProcessType;

/**
 * The change to a background process: what it is for.
 */
final class UpdateProcessData extends CommandData
{
    public function __construct(public readonly ProcessType $type) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(ProcessType $type): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
