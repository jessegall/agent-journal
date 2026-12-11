<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Http\Controllers\CreateMessageController;
use Domain\Inboxes\InboxesStore;

#[Tests(CreateMessageController::class)]
final class CreateMessageControllerTest extends EngineTestCase
{
    public function test_a_post_writes_the_message_to_the_inbox_and_goes_back(): void
    {
        $actor = $this->actor();
        $inbox = $this->domain(InboxesStore::class)->create($actor, new CreateInboxData('Team'), [$actor]);

        $response = $this->from("/inboxes/{$inbox->id}")->post("/inboxes/{$inbox->id}/messages", ['body' => 'Hello']);

        $response->assertRedirect("/inboxes/{$inbox->id}");
        $this->assertDatabaseHas('messages', ['inbox_id' => $inbox->id, 'body' => 'Hello']);
    }
}
