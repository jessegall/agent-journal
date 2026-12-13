<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Sources;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Instructions\InstructionReader;
use Override;

/**
 * The journal's own instructions, shipped in resources/instructions.
 */
final readonly class JournalInstructionSource implements InstructionSource
{
    public function __construct(private InstructionReader $reader) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        return $this->reader->piecesIn(resource_path('instructions'), InstructionSection::Journal);
    }
}
