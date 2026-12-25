<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Instructions\Attributes\InstructionText;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new piece of instructions is made with.
 */
final class CreateUserInstructionData extends CommandData
{
    public function __construct(
        #[Present, InstructionText]
        public readonly string $body,
        #[Trimmed]
        #[Max(120)]
        public readonly string $name = '',
        #[MapInputName('enabled')]
        public readonly bool $isEnabled = true,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $name, string $body, bool $isEnabled = true): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
