<?php

declare(strict_types=1);

namespace Domain\Delegation\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\InstructionReader;
use Domain\Profiles\ProfilesApi;
use Override;

/**
 * Gives an agent whose profile lets it start journal subagents the instructions for agents_dispatch.
 */
final readonly class DelegationInstructionSource implements InstructionSource
{
    public function __construct(private InstructionReader $reader, private ProfilesApi $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        if ($this->profiles->journalDispatchRefusal($actor->getKey())->isDefined()) {
            return [];
        }

        return $this->reader->piecesOfDomain(dirname(__DIR__, 2));
    }
}
