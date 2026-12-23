<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Http\Enums\CardPlace;
use Domain\Chat\Commands\PlaceChatCard\PlaceChatCardCommand;
use Domain\Chat\Events\ChatCardPlaced;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(PlaceChatCardCommand::class)]
final class PlaceChatCardTest extends EngineTestCase
{
    public function test_the_place_is_kept_for_the_actor_alone_and_once(): void
    {
        $actor = $this->actor();
        $other = $this->newActor();

        $this->recordEvents();

        $this->dispatch(new PlaceChatCardCommand('subagents', CardPlace::Window));
        $this->dispatch(new PlaceChatCardCommand('subagents', CardPlace::Window));
        $this->asActor($other, fn () => $this->dispatch(new PlaceChatCardCommand('subagents', CardPlace::Tabs)));

        $this->assertDatabaseHas('chat_card_placements', [
            'actor_id' => $actor->actorId(),
            'card_key' => 'subagents',
            'place' => 'window',
        ]);
        $this->assertDatabaseHas('chat_card_placements', ['actor_id' => $other->actorId(), 'place' => 'tabs']);
        $this->assertDatabaseCount('chat_card_placements', 2);
        $this->assertRaisedTimes(ChatCardPlaced::class, 2);
    }

    public function test_a_card_back_under_its_button_keeps_no_row(): void
    {
        $this->actor();

        $this->dispatch(new PlaceChatCardCommand('subagents', CardPlace::Tabs));
        $this->dispatch(new PlaceChatCardCommand('subagents', CardPlace::Button));

        $this->assertDatabaseEmpty('chat_card_placements');
    }
}
