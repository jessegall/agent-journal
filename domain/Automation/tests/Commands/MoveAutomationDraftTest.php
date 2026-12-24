<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\MoveAutomationDraft\MoveAutomationDraftCommand;
use Domain\Automation\Data\MoveAutomationDraftData;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Models\Inbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(MoveAutomationDraftCommand::class)]
final class MoveAutomationDraftTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_a_draft_moves_only_to_a_chat_the_actor_may_write_in(): void
    {
        [, $home, $user] = $this->workingHome();

        $draft = $this->draftIn(RecordReference::to(Inbox::class, $home)->toText());
        $otherChat = RecordReference::to(Inbox::class, $this->chatOf($user))->toText();
        $privateChat = RecordReference::to(Inbox::class, $this->chatOf($this->newActor()))->toText();

        $this->dispatch(new MoveAutomationDraftCommand($draft->id, MoveAutomationDraftData::new($otherChat)));

        $this->assertThrows(
            fn () => $this->dispatch(new MoveAutomationDraftCommand($draft->id, MoveAutomationDraftData::new($privateChat))),
            AutomationRefused::class,
        );

        $this->assertSame($otherChat, $this->storedDraft($draft->id)->place);
    }
}
