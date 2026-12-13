<?php

declare(strict_types=1);

namespace Domain\Chat\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Instructions\InstructionReader;
use Override;

/**
 * The Chat domain's instructions, shipped in its resources/instructions.
 */
final readonly class ChatInstructionSource implements InstructionSource
{
    public function __construct(private InstructionReader $reader) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        return $this->reader->piecesIn(dirname(__DIR__, 2).'/resources/instructions', InstructionSection::Domain);
    }
}
