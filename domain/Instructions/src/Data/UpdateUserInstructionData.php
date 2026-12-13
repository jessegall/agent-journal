<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Instructions\Attributes\InstructionText;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a piece of instructions; a field left out is not changed.
 */
final class UpdateUserInstructionData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[InstructionText]
        public readonly string|Optional $body = new Optional(),
        #[MapInputName('enabled')]
        public readonly bool|Optional $isEnabled = new Optional(),
    ) {}
}
