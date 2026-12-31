<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AskAboutTerminalMenu;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Jobs\NavigateMenu;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Models\TerminalMenu;
use Generator;

#[Handles(AskAboutTerminalMenuCommand::class)]
final readonly class AskAboutTerminalMenuHandler extends CommandHandler
{
    /**
     * Keeps the menu and queues the question, on the accounts of the chat's owner; one that is kept already stays as it
     * is.
     *
     * @param  AskAboutTerminalMenuCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, NavigateMenu, mixed, TerminalMenu>
     */
    public function handle(AskAboutTerminalMenuCommand $command, TerminalChat $terminalChat): Generator
    {
        $isAsked = TerminalMenu::startAsking($command->program, $command->screen);
        $menu = TerminalMenu::query()->named($command->program, $command->screen->name)->firstOrFail();

        if ($isAsked) {
            yield new NavigateMenu($menu->id, $terminalChat->owner_id);
        }

        return $menu;
    }
}
