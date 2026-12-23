<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Http\Controllers\OpenChildCardController;
use Domain\Chat\Http\Controllers\PlaceChatCardController;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PlaceChatCardController::class)]
final class PlaceChatCardControllerTest extends EngineTestCase
{
    public function test_a_card_moved_to_a_window_is_one_in_every_chat(): void
    {
        $chat = $this->chat('Talk');
        $other = $this->chat('Other talk');

        $this->from("/chats/{$chat->id}")
            ->post('/chat-cards/subagents/place', ['place' => 'window'])
            ->assertRedirect("/chats/{$chat->id}");

        $this->get("/chats/{$other->id}")->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page
                ->where('cards.0.key', 'subagents')
                ->where('cards.0.place', 'window'),
        );
    }

    public function test_a_card_moved_to_the_tabs_opens_there_at_its_own_address(): void
    {
        $chat = $this->chat('Talk');

        $this->post('/chat-cards/subagents/place', ['place' => 'tabs']);

        $this->get("/chats/{$chat->id}")->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page
                ->missing('panel.openKey')
                ->where('panel.tabs', static fn ($tabs): bool => $tabs->contains('key', 'subagents')),
        );

        $this->get("/chats/{$chat->id}/subagents")->assertRedirect("/chats/{$chat->id}?card=subagents");

        $this->get("/chats/{$chat->id}?card=subagents")->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page
                ->where('panel.openKey', 'subagents')
                ->has('panel.component'),
        );
    }

    public function test_a_page_that_names_the_card_in_its_header_keeps_it_open_without_a_word_in_its_address(): void
    {
        $chat = $this->chat('Talk');
        $header = [OpenChildCardController::CARD_HEADER => 'subagents'];

        $this->post('/chat-cards/subagents/place', ['place' => 'tabs']);

        $this->get("/chats/{$chat->id}/subagents", $header)->assertRedirect("/chats/{$chat->id}");

        $this->get("/chats/{$chat->id}", $header)->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page->where('panel.openKey', 'subagents'),
        );

        $this->get("/chats/{$chat->id}")->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page->missing('panel.openKey'),
        );
    }

    public function test_a_place_that_does_not_exist_is_refused(): void
    {
        $this->actor();

        $this->withExceptionHandling()
            ->post('/chat-cards/subagents/place', ['place' => 'ceiling'])
            ->assertSessionHasErrors('place');

        $this->assertDatabaseEmpty('chat_card_placements');
    }

    /**
     * A chat of the viewer.
     */
    private function chat(string $label): InboxContract
    {
        return $this->domain(InboxesApi::class)->create(label: $label, members: [$this->actor()]);
    }
}
