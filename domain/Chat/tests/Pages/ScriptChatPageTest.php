<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Pages\ScriptChatPage;
use Domain\Chat\Tests\Support\SeedsAccount;
use Domain\Chat\Tests\Support\SeedsScript;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;

#[Tests(ScriptChatPage::class)]
final class ScriptChatPageTest extends EngineTestCase
{
    use SeedsAccount;
    use SeedsScript;

    public function test_the_conversation_shows_beside_the_editor(): void
    {
        Queue::fake();

        $actor = $this->actor();

        $this->codexAccount();

        $script = $this->script();

        $this->post(route('scripts.chat.store', $script->id), ['body' => 'Hello']);

        $chat = $this->domain(InboxesApi::class)->forActor($actor)->sole();
        $uri = route('scripts.chat.show', [
            'script' => $script->id,
            'inbox' => $chat->id,
        ]);

        $this->get($uri)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('panel.openKey', 'chat')
            ->where('panel.component.owner', 'Chat')
            ->where('panel.tabs.3.href', route('scripts.chat', $script->id))
            ->where('conversation.key', $chat->id)
            ->has('conversation.panels', 0)
            ->where('entries.items.0.text', 'Hello')
            ->where('script.id', $script->id)
            ->etc());
    }
}
