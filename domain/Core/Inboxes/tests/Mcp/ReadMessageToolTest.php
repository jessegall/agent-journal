<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Exceptions\RecordNamedByNumber;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\ReadMessageTool;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReplacesTestTranslations;

#[TestSubject(ReadMessageTool::class)]
final class ReadMessageToolTest extends EngineTestCase
{
    use ReplacesTestTranslations;
    use SeedsInbox;
    use SeedsOutsiders;

    public function test_opening_records_the_reader(): void
    {
        $actor = $this->actor();
        [$inbox, $message] = $this->messageBy($actor);

        JournalServer::tool(ReadMessageTool::class, [
            'inbox' => $inbox->id,
            'message' => $message->id,
        ])->assertHasNoErrors()->assertSee('"body":"Hello"')->assertDontSee('null');

        $this->assertDatabaseHas('message_readers', [
            'message_id' => $message->id,
            'actor_id' => $actor->actorId(),
        ]);
    }

    public function test_a_message_from_another_journal_says_so(): void
    {
        $this->replaceTranslations('inboxes', ['mcp.tools.outsider' => 'external=:name journal=:journal']);

        $outsider = $this->outsider('Bolt');
        $inbox = $this->sharedInbox($outsider, $this->actor());
        $message = $this->asActor($outsider, fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Hello'));

        JournalServer::tool(ReadMessageTool::class, ['inbox' => $inbox->id, 'message' => $message->id])
            ->assertHasNoErrors()
            ->assertSee(['"outside":', "\"id\":\"{$message->id}\""]);
    }

    public function test_a_number_in_place_of_an_id_is_refused(): void
    {
        [$inbox] = $this->messageBy($this->actor());

        JournalServer::tool(ReadMessageTool::class, [
            'inbox' => $inbox->id,
            'message' => 404,
        ])
            ->assertHasErrors([RecordNamedByNumber::for('message', '404')->getMessage()]);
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
