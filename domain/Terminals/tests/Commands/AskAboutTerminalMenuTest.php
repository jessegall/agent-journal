<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\AskAboutTerminalMenu\AskAboutTerminalMenuCommand;
use Domain\Terminals\Jobs\NavigateMenu;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Models\TerminalMenu;
use Domain\Terminals\Tests\Concerns\ShowsMenus;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AskAboutTerminalMenuCommand::class)]
final class AskAboutTerminalMenuTest extends EngineTestCase
{
    use ShowsMenus;
    use StartsTerminalChats;

    public function test_a_menu_is_kept_once_and_asked_about_for_the_owner_of_the_chat(): void
    {
        Queue::fake([NavigateMenu::class]);

        $this->startedClaudeChat();

        $chat = TerminalChat::query()->sole();
        $command = new AskAboutTerminalMenuCommand($chat->id, 'claude', self::screenOf(self::THEMES));

        $this->dispatch($command);
        $this->dispatch($command);

        $menu = TerminalMenu::query()->sole();
        $job = Queue::pushed(NavigateMenu::class)->sole();

        $this->assertTrue($menu->isBeingAsked());
        $this->assertSame([$menu->id, $chat->owner_id], [$job->terminalMenuId, $job->userId]);
    }
}
