<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Chat;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Secrets\Chat\InsertSecret;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\EngineTestCase;

#[CoversClass(InsertSecret::class)]
final class SecretInMessageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsSecrets;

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
