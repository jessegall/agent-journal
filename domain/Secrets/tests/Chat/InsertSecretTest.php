<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Chat;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Secrets\Chat\InsertSecret;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(InsertSecret::class)]
final class InsertSecretTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsSecrets;

    public function test_the_message_field_gets_the_lock_with_the_names_of_the_viewers_secrets_alone(): void
    {
        $this->fakeSecrets();

        $this->actor();

        $secret = $this->savedSecret('first');

        $this->get('/secrets')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('composer.insertion.path', $this->app->make(InsertSecret::class)->component()->path)
            ->where('composer.names', [$secret->token() => 'Build server'])
            ->missing('secretChoices')
            ->reloadOnly('secretChoices', fn (AssertableInertia $reload) => $reload
                ->has('secretChoices', 1)
                ->where('secretChoices.0.token', $secret->token())));

        $this->actingAs($this->newActor());

        $this->get('/secrets')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('composer.names', [])
            ->reloadOnly('secretChoices', fn (AssertableInertia $reload) => $reload->has('secretChoices', 0)));
    }

    public function test_a_message_shows_the_name_of_a_secret_and_keeps_its_token_as_the_written_text(): void
    {
        $this->fakeSecrets();

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor(), $agent]);
        $token = $this->savedSecret('first')->token();

        $this->asActor($agent, static fn () => $inboxes->send($chat->id, "I used {$token}"));

        $entry = $this->get("/chats/{$chat->id}")->inertiaProps('entries')['items'][0];

        $this->assertStringContainsString('I used Build server', $entry['html']);
        $this->assertSame("I used {$token}", $entry['text']);
    }
}
