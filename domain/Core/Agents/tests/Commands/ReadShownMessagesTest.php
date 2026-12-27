<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\IndexMessagesTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadShownMessagesCommand::class)]
final class ReadShownMessagesTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_messages_an_agent_was_shown_are_read_and_a_newer_one_waits(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;
        $inboxes = $this->domain(InboxesApi::class);
        $shown = $inboxes->send($chatId, 'Look at the socket.');

        $this->asActor(
            $agent,
            fn () => $this->dispatch(new ReadShownMessagesCommand([$chatId], [$shown->id => $shown->version])),
        );

        $inboxes->send($chatId, 'And at the plug.');

        $this->asActor($agent, static fn () => JournalServer::tool(IndexMessagesTool::class, []))
            ->assertHasNoErrors()
            ->assertSee('And at the plug.')
            ->assertDontSee('Look at the socket.');
    }
}
