<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;

/**
 * An action of a proposed service as the agent that proposed it reads it.
 */
final class ProposalActionData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $request,
        public readonly string $runs,
        public readonly bool $signsIn,
    ) {}
}
