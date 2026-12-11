<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Http\Controllers\DeleteInboxController;
use Domain\Inboxes\InboxesStore;

#[Tests(DeleteInboxController::class)]
final class DeleteInboxControllerTest extends EngineTestCase
{
    public function test_a_post_deletes_the_inbox_and_goes_to_the_list(): void
    {
        $actor = $this->actor();
        $inbox = $this->domain(InboxesStore::class)->create($actor, new CreateInboxData('Team'), [$actor]);

        $this->post("/inboxes/{$inbox->id}/remove")->assertRedirect('/inboxes')->assertInertiaFlash('notice', $inbox->deletedNotice());

        $this->assertDatabaseMissing('inboxes', ['id' => $inbox->id]);
    }
}
