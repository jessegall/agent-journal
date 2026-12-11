<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Http\Controllers\UpdateInboxController;
use Domain\Inboxes\InboxesStore;

#[Tests(UpdateInboxController::class)]
final class UpdateInboxControllerTest extends EngineTestCase
{
    public function test_a_post_renames_the_inbox_and_goes_back(): void
    {
        $actor = $this->actor();
        $inbox = $this->domain(InboxesStore::class)->create($actor, new CreateInboxData('Team'), [$actor]);

        $this->from("/inboxes/{$inbox->id}")->post("/inboxes/{$inbox->id}", ['label' => 'Crew'])->assertRedirect("/inboxes/{$inbox->id}");

        $this->assertDatabaseHas('inboxes', ['id' => $inbox->id, 'label' => 'Crew']);
    }
}
