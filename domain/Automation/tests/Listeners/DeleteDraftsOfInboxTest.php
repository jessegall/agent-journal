<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Listeners;

use App\Engine\Records\RecordReference;
use Domain\Automation\Listeners\DeleteDraftsOfInbox;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(DeleteDraftsOfInbox::class)]
final class DeleteDraftsOfInboxTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_the_drafts_of_a_deleted_chat_go_and_those_of_another_chat_stay(): void
    {
        [, $home, $user] = $this->workingHome();

        $this->draftIn(RecordReference::to(Inbox::class, $home)->toText());

        $kept = $this->draftIn(RecordReference::to(Inbox::class, $this->chatOf($user))->toText());

        $this->dispatch(new DeleteInboxCommand($home));

        $this->assertSame([$kept->id], AutomationDraft::query()->pluck('id')->all());
    }
}
