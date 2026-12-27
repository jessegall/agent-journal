<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Scripts\Http\Pages\ScriptChatPage;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptChatPage::class)]
final class ScriptChatPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsScripts;

    public function test_the_conversation_shows_beside_the_editor(): void
    {
        Queue::fake();

        $actor = $this->actor();

        $this->codexAccount('Work');

        $script = $this->script();

        $this->post(route('scripts.chat.store', $script->id), ['body' => 'Hello']);

        $chat = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($actor))->sole();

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
            ->missing('conversation.panelOpener')
            ->where('entries.items.0.text', 'Hello')
            ->where('script.id', $script->id)
            ->has('agentMenu.agent.name')
            ->etc());
    }

    public function test_the_chat_of_one_script_opens_only_the_second_script_at_the_address_of_that_one(): void
    {
        Queue::fake();

        $actor = $this->actor();

        $this->codexAccount('Work');

        $first = $this->script();
        $second = $this->script();

        $this->post(route('scripts.chat.store', $first->id), ['body' => 'Hello']);

        $chat = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($actor))->sole();

        $this->withExceptionHandling()
            ->get(route('scripts.chat.show', [
                'script' => $second->id,
                'inbox' => $chat->id,
            ]))
            ->assertRedirect(route('scripts.show', $second->id));
    }
}
