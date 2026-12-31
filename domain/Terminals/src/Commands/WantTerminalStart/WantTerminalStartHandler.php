<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\WantTerminalStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;
use Domain\Terminals\Support\WantedStarts;

#[Handles(WantTerminalStartCommand::class)]
final readonly class WantTerminalStartHandler extends CommandHandler
{
    public function __construct(private WantedStarts $wanted) {}

    /**
     * Keeps the wish, and notes its machine so the next program there that asks reads it.
     *
     * @param  WantTerminalStartCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return TerminalChatResource
     */
    public function handle(WantTerminalStartCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $terminalChat->wantStart();

        if ($terminalChat->start_wanted_since->isDefined() && $terminalChat->machine_mark->isDefined()) {
            $this->wanted->note($terminalChat->machine_mark->get(), $terminalChat->startableFrom());
        }

        return $terminalChat->asResource();
    }
}
