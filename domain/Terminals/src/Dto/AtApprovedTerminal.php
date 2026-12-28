<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Data\ContinuationProofData;

/**
 * The terminal the owner of a chat allowed to take it up.
 */
final class AtApprovedTerminal extends JournalDto implements AgentPlace
{
    public function __construct(
        public readonly string $chatId,
        public readonly ProjectContract $project,
        public readonly string $tokenHash,
        public readonly ContinuationProofData $proof,
        public readonly TerminalRegistration $registration,
    ) {}
}
