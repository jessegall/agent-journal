<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\UpdateMessageTool;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Tests\Support\GuardsAgentMessages;
use Domain\Core\Inboxes\Tests\Support\RefusingGuard;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateMessageTool::class)]
final class UpdateMessageToolTest extends EngineTestCase
{
    use GuardsAgentMessages;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_writer_changes_the_text(): void
    {
        [$inbox, $message] = $this->messageBy($this->actor());

        JournalServer::tool(UpdateMessageTool::class, [
            'inbox' => $inbox->id,
            'message' => $message->id,
            'body' => 'Changed',
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
            'body' => 'Changed',
        ]);
    }

    public function test_a_change_a_guard_refuses_keeps_the_text(): void
    {
        $agent = $this->agentActor();
        [$inbox, $message] = $this->messageBy($agent);
        $this->guardMessagesWith(new RefusingGuard([$inbox->id]));

        $arguments = [
            'inbox' => $inbox->id,
            'message' => $message->id,
            'body' => 'Changed',
        ];

        $this->asActor($agent, fn () => JournalServer::tool(UpdateMessageTool::class, $arguments))
            ->assertSee(RefusingGuard::REASON);

        $this->assertDatabaseHas('messages', ['id' => $message->id, 'body' => 'Hello']);
    }

    /**
     * @param  Actor  $writer
     * @return array{InboxResource, MessageResource}
     */
    private function messageBy(Actor $writer): array
    {
        $inbox = $this->inboxWith($writer);

        $message = $this->asActor(
            $writer,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Hello'),
        );

        return [$inbox, $message];
    }
}
