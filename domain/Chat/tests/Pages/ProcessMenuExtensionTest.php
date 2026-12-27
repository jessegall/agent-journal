<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Options\None;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Actions\PageMenuActionData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Http\Menus\ProcessMenuExtension;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProcessMenuExtension::class)]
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

    public function test_a_background_command_has_stop_as_its_last_item_until_it_ended(): void
    {
        $this->workingChat();

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor', 'usedMemoryOf', 'outputOf')->andReturn(None::create());
        $launcher->shouldReceive('start')->andReturnTrue();

        $process = $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('server', 'npm start')),
        );

        $stop = PageActionData::ofCommand(__('chat.command_card.stop'), StopProcessCommand::class, $process->id);

        $this->assertContains($stop->href->get(), $this->addressesOf($process->id));

        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new(exitCode: 0)));

        $this->assertNotContains($stop->href->get(), $this->addressesOf($process->id));
    }

    /**
     * The addresses the items of the menu of the process post to or open.
     *
     * @param  string  $processId
     * @return list<string>
     */
    private function addressesOf(string $processId): array
    {
        $record = RecordReference::to(Process::class, $processId);
        $request = new MenuRequest(RecordMenu::KEY, $record->toText(), $this->current()->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();
        $addresses = [];

        foreach (array_merge(...array_column($menu->groups, 'items')) as $item) {
            foreach ($item->action as $action) {
                array_push($addresses, ...($action instanceof PageMenuActionData ? $action->page->href : []));
            }
        }

        return $addresses;
    }
}
