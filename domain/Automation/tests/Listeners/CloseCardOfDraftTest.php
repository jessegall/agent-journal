<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Listeners;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
use Domain\Automation\Listeners\CloseCardOfDraft;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Models\Inbox;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(CloseCardOfDraft::class)]
final class CloseCardOfDraftTest extends EngineTestCase
{
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_the_card_of_a_deleted_draft_goes_from_its_chat(): void
    {
        [$agent, $home] = $this->workingHome();

        $chat = RecordReference::to(Inbox::class, $home)->toText();
        $draft = $this->asActor($agent, fn () => $this->draftIn($chat, self::completeFields()));

        $this->assertSame(1, DockItem::query()->openIn($home)->count());

        $this->dispatch(new DeleteAutomationDraftCommand($draft->id));

        $this->assertSame(0, DockItem::query()->openIn($home)->count());
    }
}
