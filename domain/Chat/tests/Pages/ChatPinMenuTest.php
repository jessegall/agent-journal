<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\ChatPinMenu;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ChatPinMenu::class)]
final class ChatPinMenuTest extends EngineTestCase
{
    use SeedsChatPins;
    use SeedsDockItems;

    public function test_a_pinned_address_shows_all_its_words_then_open_copy_link_and_close(): void
    {
        $chatId = $this->dockChat();
        $pin = $this->pin($chatId, 'https://example.com/booking', 'The new booking page is ready');

        $menu = $this->open($pin->id)->get()->toArray();
        [$open, $copy, $close] = $menu['groups'][0]['items'];

        $this->assertSame('The new booking page is ready', $menu['heading']);
        $this->assertSame('chat.open-pin', $open['action']['type']);
        $this->assertSame('https://example.com/booking', $copy['action']['text']);

        $this->from("/chats/{$chatId}")->post($close['action']['page']['href'])->assertRedirect("/chats/{$chatId}");
        $this->assertSame([], $this->pinnedTextsIn($chatId));
        $this->assertTrue($this->open($pin->id)->isEmpty());
    }

    public function test_a_pinned_record_has_no_link_to_copy_and_no_menu_once_it_is_deleted(): void
    {
        $chatId = $this->dockChat();
        $record = $this->taskRecord();
        $pin = $this->pin($chatId, $record);

        $this->assertCount(2, $this->open($pin->id)->get()->groups[0]->items);

        $this->dispatch(new DeleteTaskCommand(RecordReference::fromText($record)->id));

        $this->assertTrue($this->open($pin->id)->isEmpty());
    }

    public function test_a_pin_of_a_chat_the_viewer_is_not_in_has_no_menu(): void
    {
        $pin = $this->pin($this->dockChat(), 'https://example.com/booking');

        $this->asActor($this->newActor(), fn () => $this->assertTrue($this->open($pin->id)->isEmpty()));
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
