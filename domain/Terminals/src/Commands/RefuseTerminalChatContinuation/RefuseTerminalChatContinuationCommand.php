<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RefuseTerminalChatContinuation;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\RefuseTerminalChatContinuationData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Refuses the terminal that requested to take up the offline terminal chat of the owner.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
#[PageCommand]
#[Policy(TerminalChat::class, Authorize::Update)]
final readonly class RefuseTerminalChatContinuationCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public RefuseTerminalChatContinuationData $data,
    ) {}
}
