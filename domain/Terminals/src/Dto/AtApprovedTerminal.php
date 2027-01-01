<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Data\ContinuationProofData;

/**
 * The terminal the owner of a chat allowed to take it up.
 */
final class AtApprovedTerminal extends JournalDto implements AgentPlace
{
    /**
     * @param  string  $chatId
     * @param  ProjectContract  $project
     * @param  string  $tokenHash
     * @param  ContinuationProofData  $proof
     * @param  TerminalRegistration  $registration
     * @param  Option<string>  $machineMark
     * @param  Option<string>  $linkedFolder
     */
    public function __construct(
        public readonly string $chatId,
        public readonly ProjectContract $project,
        public readonly string $tokenHash,
        public readonly ContinuationProofData $proof,
        public readonly TerminalRegistration $registration,
        public readonly Option $machineMark = new None(),
        public readonly Option $linkedFolder = new None(),
    ) {}
}
