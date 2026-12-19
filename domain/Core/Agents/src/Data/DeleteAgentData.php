<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;

/**
 * How an agent is deleted: forced, it is deleted while a run keeps it busy, and that run ends.
 */
final class DeleteAgentData extends CommandData
{
    public function __construct(
        public readonly bool $isForced = false,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(bool $isForced = false): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
