<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Sources;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\InstructionReader;
use Override;

/**
 * The instructions of the running domains, each shipped in its own resources/instructions.
 */
final readonly class DomainInstructionSource implements InstructionSource
{
    public function __construct(private DomainRegistry $domains, private InstructionReader $reader) {}

    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        $pieces = array_map($this->reader->piecesOfDomain(...), $this->domains->domains());

        return array_merge(...$pieces);
    }
}
