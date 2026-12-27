<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Http;

use App\Http\Controllers\OpenChildCardController;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenChildCardController::class)]
final class OpenChildCardControllerTest extends EngineTestCase
{
    use SeedsInbox;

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

    /**
     * A chat of the viewer.
     */
    private function chat(string $label): InboxContract
    {
        return $this->openInbox($label, [$this->actor()]);
    }
}
