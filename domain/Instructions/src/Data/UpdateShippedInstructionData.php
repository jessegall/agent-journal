<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Engine\Data\CommandData;
use App\Engine\Instructions\Attributes\InstructionText;

/**
 * The user's text of a shipped piece of instructions.
 */
final class UpdateShippedInstructionData extends CommandData
{
    public function __construct(
        #[InstructionText]
        public readonly string $body,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $body): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
