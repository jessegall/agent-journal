<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Scripts\Http\Controllers\OpenScriptChatController;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenScriptChatController::class)]
final class OpenScriptChatControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsScripts;

    public function test_a_script_without_a_chat_opens_the_box_that_starts_one(): void
    {
        $this->actor();

        $script = $this->script();

        $this->get(route('scripts.chat', $script->id))->assertRedirect(route('scripts.chat.start', $script->id));
    }

    public function test_the_newest_chat_of_the_script_opens_for_its_member_alone(): void
    {
        Queue::fake();

        $actor = $this->actor();

        $this->codexAccount('Work');

        $script = $this->script();

        $this->post(route('scripts.chat.store', $script->id), ['body' => 'Hello']);

        $chat = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($actor))->sole();

        $this->get(route('scripts.chat', $script->id))
            ->assertRedirect(route('scripts.chat.show', [
                'script' => $script->id,
                'inbox' => $chat->id,
            ]));

        $this->actor();

        $this->get(route('scripts.chat', $script->id))->assertRedirect(route('scripts.chat.start', $script->id));
    }
}
