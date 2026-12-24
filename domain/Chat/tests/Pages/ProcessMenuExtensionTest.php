<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Http\Menus\ProcessMenuExtension;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ProcessMenuExtension::class)]
final class ProcessMenuExtensionTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_the_card_of_a_command_in_a_chat_opens_it_and_copies_its_command(): void
    {
        $record = RecordReference::to(Process::class, $this->commandIn($this->workingChat(), 'call-1'));

        $request = new MenuRequest(RecordMenu::KEY, $record->toText(), $this->current()->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();
        $items = array_merge(...array_column($menu->groups, 'items'));
        $copy = $items[1]->action->get();

        $this->assertSame([__('core.frontend.words.open'), __('chat.terminal_command_menu.copy_command')], [
            $items[0]->label,
            $items[1]->label,
        ]);

        $this->assertInstanceOf(CopyTextMenuActionData::class, $copy);
        $this->assertSame('make', $copy->text);
    }
}
