<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
use Domain\Automation\Commands\RunAutomationDraft\RunAutomationDraftCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteAutomationDraftCommand::class)]
final class DeleteAutomationDraftTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_a_draft_goes_with_the_hidden_automation_it_was_tried_with(): void
    {
        $fields = self::completeFields();

        $fields['action']['key'] = 'desks.note';

        $draft = $this->draftIn($this->deskOf($this->actor()), $fields);

        $this->dispatch(new RunAutomationDraftCommand($draft->id, $draft->version, RunNowData::new('press')));
        $this->dispatch(new DeleteAutomationDraftCommand($draft->id));

        $this->assertSame([0, 0], [AutomationDraft::query()->count(), Automation::query()->count()]);
    }
}
