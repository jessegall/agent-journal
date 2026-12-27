<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Http\Menus\RecordMenu;
use Domain\Chat\Http\Menus\PinMenuExtension;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Inertia\Testing\AssertableInertia;
use Tests\Chat\Support\DocksTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PinMenuExtension::class)]
final class PinMenuExtensionOfDomainsTest extends EngineTestCase
{
    use DocksTasks;
    use SeedsChatPins;
    use SeedsDockItems;

    public function test_a_record_is_pinned_at_the_top_of_the_chat_it_is_opened_from(): void
    {
        $chatId = $this->dockChat();
        $record = $this->taskRecord();

        [$pin] = $this->pinItemsAt("/chats/{$chatId}", $record);

        $this->from("/chats/{$chatId}")->post($pin['action']['page']['href'])->assertRedirect("/chats/{$chatId}");

        $this->assertSame(['Fix the socket'], $this->pinnedTextsIn($chatId));
        $this->assertDatabaseHas('chat_pins', ['destination' => $record]);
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
