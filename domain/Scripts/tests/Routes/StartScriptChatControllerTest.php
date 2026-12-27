<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Profiles\Models\Profile;
use Domain\Scripts\Http\Controllers\StartScriptChatController;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartScriptChatController::class)]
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

        $chat = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($actor))->sole();

        $response->assertRedirect(route('scripts.chat.show', [
            'script' => $script->id,
            'inbox' => $chat->id,
        ]));

        $haystack = array_map(
            static fn (MessageContract $message): string => $message->body,
            $this->messagesIn($chat->id),
        );

        $this->assertContains(
            self::MESSAGE,
            $haystack,
        );

        $subject = RecordReference::to(Script::class, $script->id);
        $chatIds = $this->app->make(LinkReader::class)->idsWithSubject($subject, Inbox::class);

        $this->assertSame([$chat->id], $chatIds);

        $agentIds = array_values(
            array_diff(
                $this->domain(InboxesApi::class)
                    ->findMany(InboxFilters::all()->withMembers()->only($chat->id))
                    ->sole()
                    ->memberActorIds(),
                [$actor->actorId()],
            ),
        );

        $profile = Profile::query()->forAgent($agentIds[0])->sole();
        $agent = Agent::query()->forActorIds([$agentIds[0]])->sole();

        $this->assertSame('scripts.script-editor', $profile->key->get());
        $this->assertSame(new CodexAccountProvider()->models()->everyday()->key(), $profile->model);

        $this->assertSame(
            [$agent->driver::provider(), $agent->model->key(), $agent->effort->key()],
            [$profile->driver::class, $profile->model, $profile->effort],
        );
    }

    public function test_a_message_without_a_word_starts_nothing(): void
    {
        $actor = $this->actor();

        $this->codexAccount('Work');

        $this->withExceptionHandling()
            ->post(route('scripts.chat.store', $this->script()->id), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertCount(0, $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($actor)));
    }
}
