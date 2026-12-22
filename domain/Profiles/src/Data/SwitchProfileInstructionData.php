<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Instructions\InstructionsDomain;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * An instruction and whether the agents of a profile get it.
 */
#[RequiresOptionalDomain(InstructionsDomain::class)]
final class SwitchProfileInstructionData extends JournalData
{
    public function __construct(
        #[Max(200)]
        public readonly string $instructionKey,
        public readonly bool $isGiven,
    ) {}
}
