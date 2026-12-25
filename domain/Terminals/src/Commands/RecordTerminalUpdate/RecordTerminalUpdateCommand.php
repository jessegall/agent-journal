<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordTerminalUpdate;

use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Records how a terminal stands with the files of the journal, as it said with a sign.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RecordTerminalUpdateCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public TerminalUpdateData $state,
    ) {}
}
