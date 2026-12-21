<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Http\Menus\RecordMenu;
use Domain\Chat\Http\Menus\PinMenuExtension;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PinMenuExtension::class)]
final class PinMenuExtensionTest extends EngineTestCase
{
    use SeedsChatPins;
    use SeedsDockItems;

    public function test_a_record_is_pinned_at_the_top_of_the_chat_it_is_opened_from(): void
    {
        $chatId = $this->dockChat();
        $record = $this->taskRecord();

        [$pin] = $this->pinItemsAt("/chats/{$chatId}", $record);

        $this->from("/chats/{$chatId}")->post($pin['action']['page']['href'])->assertRedirect("/chats/{$chatId}");

        $this->assertSame(['Fix'], $this->pinnedTextsIn($chatId));
        $this->assertDatabaseHas('chat_pins', ['destination' => $record]);
    }

    public function test_a_record_on_its_own_page_offers_no_chat_to_pin_it_in(): void
    {
        $this->dockChat();

        $this->assertSame([], $this->pinItemsAt('/tasks', $this->taskRecord()));
    }

    /**
     * What the menu of the record offers to pin on the page at the address.
     *
     * @param  string  $address
     * @param  string  $record
     * @return list<array<string, mixed>>
     */
    private function pinItemsAt(string $address, string $record): array
    {
        $target = RecordMenu::KEY.'/'.rawurlencode($record);
        $page = AssertableInertia::fromTestResponse(
            $this->get("{$address}?menuTarget={$target}&menuOpening=first"),
        );
        $groups = [];

        $page->reloadOnly('menuReply', static function (AssertableInertia $reload) use (&$groups): void {
            $menu = $reload->toArray()['props']['menuReply']['menu'];
            $groups = array_column($menu['groups'], 'items', 'key');
        });

        return $groups['pin'] ?? [];
    }
}
