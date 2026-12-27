<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\ChatPinMenu;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Tests\Chat\Support\DocksTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatPinMenu::class)]
final class ChatPinMenuOfDomainsTest extends EngineTestCase
{
    use DocksTasks;
    use SeedsChatPins;
    use SeedsDockItems;

    public function test_a_pinned_record_has_no_link_to_copy_and_no_menu_once_it_is_deleted(): void
    {
        $chatId = $this->dockChat();
        $record = $this->taskRecord();
        $pin = $this->pin($chatId, $record);

        $this->assertCount(2, $this->open($pin->id)->get()->groups[0]->items);

        $this->dispatch(new DeleteTaskCommand(RecordReference::fromText($record)->id));

        $this->assertTrue($this->open($pin->id)->isEmpty());
    }

    /**
     * The menu of the pin, as the signed-in actor opens it.
     *
     * @param  string  $pinId
     * @return Option<MenuData>
     */
    private function open(string $pinId): Option
    {
        $request = new MenuRequest(ChatPinMenu::KEY, $pinId, $this->current()->actor());

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
