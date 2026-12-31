<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ContinueTerminalChatHeadless;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;
use Domain\Terminals\Support\HeadlessContinuation;
use Domain\Terminals\Support\WantedStarts;

#[Handles(ContinueTerminalChatHeadlessCommand::class)]
final readonly class ContinueTerminalChatHeadlessHandler extends CommandHandler
{
    public function __construct(private HeadlessContinuation $continuation, private WantedStarts $wanted) {}

    /**
     * Keeps the start as wanted and notes its machine, so the next program there that asks starts it.
     *
     * @param  ContinueTerminalChatHeadlessCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return TerminalChatResource
     */
    public function handle(ContinueTerminalChatHeadlessCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        foreach ($this->continuation->blockerOf($terminalChat) as $reason) {
            throw TerminalChatRefused::cannotGoOn($reason);
        }

        $machine = $this->continuation->machineOf($terminalChat)->get();

        $terminalChat->askStartByHand($machine);

        $this->wanted->note($machine, $terminalChat->startableFrom());

        return $terminalChat->asResource();
    }
}
