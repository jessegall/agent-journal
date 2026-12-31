<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Actors\Models\Actor;
use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Events\ChatPinDeleted;
use Domain\Chat\Exceptions\ChatPinRefused;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(DeleteChatPinCommand::class)]
final class DeleteChatPinTest extends EngineTestCase
{
    use SeedsChatPins;
    use SeedsDockItems;
    use SwitchesPages;

    public function test_a_closed_pin_is_gone_from_the_chat(): void
    {
        $chatId = $this->dockChat();
        $pin = $this->pin($chatId, 'https://example.com/booking');

        $this->recordEvents();
        $this->dispatch(new DeleteChatPinCommand($chatId, $pin->id));

        $this->assertSame([], $this->pinnedTextsIn($chatId));
        $this->assertRaised(ChatPinDeleted::class);
    }

    public function test_the_page_that_closed_a_pin_gets_the_pins_without_it(): void
    {
        $chatId = $this->dockChat();
        $pin = $this->pin($chatId, 'https://example.com/booking');
        $shown = $this->openWhole(route('chats.show', $chatId, absolute: false));
        $this->app->forgetScopedInstances();

        $close = $shown['props']['pins'][0]['close'];
        $this->assertStringStartsWith("pin:{$pin->id}:", $close['removes'][0]);

        $sent = $this->press($shown, 'post', $close['href'])->assertOk()->json('props');

        $this->assertSame([], $sent['pins']);
    }

    public function test_a_pin_of_another_chat_stays(): void
    {
        $chatId = $this->dockChat();
        $pin = $this->pin($chatId, 'https://example.com/booking');
        $otherChatId = $this->dockChat();

        $this->assertThrows(
            fn () => $this->dispatch(new DeleteChatPinCommand($otherChatId, $pin->id)),
            ChatPinRefused::class,
        );
        $this->assertCount(1, $this->pinnedTextsIn($chatId));
    }

    public function test_who_is_no_user_cannot_take_away_the_pin_of_another(): void
    {
        $chatId = $this->dockChat();
        $pin = $this->pin($chatId, 'https://example.com/booking');
        $stranger = new Actor();
        $stranger->name = 'Bolt';

        $stranger->save();

        $delete = fn (): mixed => $this->dispatch(new DeleteChatPinCommand($chatId, $pin->id));

        $this->assertThrows(fn () => $this->asActor($stranger, $delete), ChatPinRefused::class);
        $this->assertCount(1, $this->pinnedTextsIn($chatId));
    }
}
