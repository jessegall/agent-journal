<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\InstructionReader;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * Gives an agent whose profile lets it start journal subagents the instructions for agents_dispatch.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class DispatchInstructionSource implements InstructionSource
{
    public function __construct(private InstructionReader $reader, private ProfilesApi $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        if (! $this->profiles->allowsJournalDispatch($actor->getKey())) {
            return [];
        }

        return $this->reader->piecesOfDomain(dirname(__DIR__, 2));
    }
}
