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

        $this->get(route('scripts.chat.show', [
            'script' => $script->id,
            'inbox' => $chat->id,
        ]))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('scripts/Index')
            ->where('panels.openKey', 'chat')
            ->where('panels.component.owner', 'Chat')
            ->where('panels.panels.2.href', route('scripts.chat', $script->id))
            ->where('conversation.key', $chat->id)
            ->where('entries.0.text', 'Hello')
            ->where('script.id', $script->id)
            ->etc());
    }
}
