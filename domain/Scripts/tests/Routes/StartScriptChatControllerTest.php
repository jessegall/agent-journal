<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Profiles\ProfilesApi;
use Domain\Scripts\Http\Controllers\StartScriptChatController;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Illuminate\Support\Facades\Queue;

#[Tests(StartScriptChatController::class)]
final class StartScriptChatControllerTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsScripts;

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
        $this->assertContains(self::MESSAGE, array_map(static fn (MessageResource $message): string => $message->body, $this->messagesIn($chat->id)));

        $links = $this->app->make(LinkReader::class)->of(RecordReference::to(Script::class, $script->id));

        $this->assertSame([$chat->id], $links->where('source_id', $chat->id)->pluck('source_id')->all());

        $agentIds = array_values(array_diff($this->domain(InboxesApi::class)->memberIdsOf($chat->id), [$actor->getKey()]));

        $profile = $this->domain(ProfilesApi::class)->forAgent($agentIds[0])->get();
        $provider = $this->app->make(AccountProviderRegistry::class)->all()[0];

        $this->assertSame('scripts.script-editor', $profile->key->get());
        $this->assertSame($provider->everydayModel()->key(), $profile->model);
    }

    public function test_a_message_without_a_word_starts_nothing(): void
    {
        $actor = $this->actor();

        $this->codexAccount('Work');

        $this->withExceptionHandling()->post(route('scripts.chat.store', $this->script()->id), ['body' => ''])->assertSessionHasErrors('body');

        $this->assertCount(0, $this->domain(InboxesApi::class)->forActor($actor));
    }
}
