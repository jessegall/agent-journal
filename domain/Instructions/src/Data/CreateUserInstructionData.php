<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Instructions\Attributes\InstructionText;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new piece of instructions is made with.
 */
final class CreateUserInstructionData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $name,
        #[Present, InstructionText]
        public readonly string $body,
        #[MapInputName('enabled')]
        public readonly bool $isEnabled = true,
    ) {}
}
