<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Domain\Projects\Enums\DispatchMode;

/**
 * How a subagent works: in its parent's folder, only reading, or in a copy of its own.
 */
final class StartSubagentCheckoutData extends CommandData
{
    public function __construct(
        public readonly DispatchMode $mode,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(DispatchMode $mode): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
