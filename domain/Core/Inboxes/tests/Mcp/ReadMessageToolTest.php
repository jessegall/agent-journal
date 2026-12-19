<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Exceptions\RecordNumberUnknown;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\ReadMessageTool;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[ToolTest(ReadMessageTool::class)]
final class ReadMessageToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_opening_records_the_reader(): void
    {
        $actor = $this->actor();
        [$inbox, $message] = $this->messageBy($actor);

        JournalServer::tool(ReadMessageTool::class, [
            'inbox' => $inbox->id,
            'message' => $message->id,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('message_readers', [
            'message_id' => $message->id,
            'actor_id' => $actor->actorId(),
        ]);
    }

    public function test_a_message_is_named_by_its_number_in_the_inbox(): void
    {
        $actor = $this->actor();

        $this->messageBy($actor);

        [$inbox, $message] = $this->messageBy($actor);

        foreach ([$message->number, (string) $message->number] as $number) {
            JournalServer::tool(ReadMessageTool::class, [
                'inbox' => $inbox->id,
                'message' => $number,
            ])
                ->assertHasNoErrors()
                ->assertSee($message->id);
        }
    }

    public function test_a_number_the_inbox_does_not_have_is_refused(): void
    {
        [$inbox] = $this->messageBy($this->actor());

        JournalServer::tool(ReadMessageTool::class, [
            'inbox' => $inbox->id,
            'message' => 404,
        ])
            ->assertHasErrors([RecordNumberUnknown::for('message', 404)->getMessage()]);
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
