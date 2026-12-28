<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Data\CreateTerminalChatData;

/**
 * A terminal on the user's machine, in the linked folder where they typed the journal command.
 */
final class InTerminal extends JournalDto implements AgentPlace
{
    /**
     * @param  ProjectContract  $project
     * @param  CreateTerminalChatData  $chat
     * @param  string  $tokenHash
     * @param  TerminalRegistration  $registration
     * @param  Option<string>  $executionHost
     * @param  Option<string>  $linkedFolder
     */
    public function __construct(
        public readonly ProjectContract $project,
        public readonly CreateTerminalChatData $chat,
        public readonly string $tokenHash,
        public readonly TerminalRegistration $registration,
        public readonly Option $executionHost = new None(),
        public readonly Option $linkedFolder = new None(),
    ) {}
}
