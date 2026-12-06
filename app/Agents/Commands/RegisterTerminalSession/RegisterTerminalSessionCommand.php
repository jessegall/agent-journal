<?php

declare(strict_types=1);

namespace App\Agents\Commands\RegisterTerminalSession;

use App\Agents\AgentCommand;
use App\Agents\Data\TerminalRegistration;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Enums\CommandEntry;

/**
 * A linked folder's launcher registers a new terminal agent: its name, the command the owner typed, the terminal
 * it runs in and the digest of the session token the launcher made. Only the terminal link entry runs it.
 *
 * @extends AgentCommand<TerminalRegistration>
 */
#[ReadsOneSnapshot]
#[CommandEntryAttribute(CommandEntry::TerminalLink)]
final readonly class RegisterTerminalSessionCommand extends AgentCommand
{
    public function __construct(
        public string $hostMachineFolderId,
        public string $hostCommand,
        public string $agentName,
        public string $terminalName,
        public string $tokenDigest,
        public string $model,
        public string $effort,
    ) {}
}
