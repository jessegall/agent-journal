<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\StartScriptChatController;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Chat\Tests\Support\SeedsScript;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Queue;

#[Tests(StartScriptChatController::class)]
final class StartScriptChatControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsScript;

    private const string MESSAGE = 'Refuse a stop without tests.';

    public function test_the_first_message_starts_the_chat_of_the_script_and_opens_it(): void
    {
        Queue::fake();

        $actor = $this->actor();

        $this->codexAccount('Work');

        $script = $this->script();

        $response = $this->post(route('scripts.chat.store', $script->id), ['body' => self::MESSAGE]);

        $chat = $this->domain(InboxesApi::class)->forActor($actor)->sole();

        $response->assertRedirect(route('scripts.chat.show', ['script' => $script->id, 'inbox' => $chat->id]));
        $this->assertDatabaseHas('messages', ['inbox_id' => $chat->id, 'body' => self::MESSAGE]);

        $this->assertDatabaseHas('record_links', [
            'source_id' => $chat->id,
            'target_type' => 'script',
            'target_id' => $script->id,
        ]);

        $this->assertDatabaseHas('profiles', ['key' => 'chat.script-editor']);
    }

    public function test_a_message_without_a_word_starts_nothing(): void
    {
        $this->actor();
        $this->codexAccount('Work');

        $this->withExceptionHandling()->post(route('scripts.chat.store', $this->script()->id), ['body' => ''])->assertSessionHasErrors('body');

        $this->assertDatabaseCount('inboxes', 0);
    }
}
