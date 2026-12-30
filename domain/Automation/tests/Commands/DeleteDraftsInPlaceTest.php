<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\DeleteDraftsInPlace\DeleteDraftsInPlaceCommand;
use Domain\Automation\Commands\RunAutomationDraft\RunAutomationDraftCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Events\AutomationDraftsDeleted;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteDraftsInPlaceCommand::class)]
final class DeleteDraftsInPlaceTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_the_drafts_of_the_place_go_with_what_they_were_tried_with(): void
    {
        $place = $this->deskOf($this->actor());
        $fields = self::completeFields();

        $fields['action']['key'] = 'desks.note';

        $tried = $this->draftIn($place, $fields);

        $this->draftIn($place);
        $this->dispatch(new RunAutomationDraftCommand($tried->id, $tried->version, RunNowData::new('press')));
        $this->recordEvents();

        $this->dispatch(new DeleteDraftsInPlaceCommand($place));

        $this->assertSame(0, AutomationDraft::query()->count());
        $this->assertSame(0, Automation::query()->count());
        $this->assertRaised(AutomationDraftsDeleted::class);
    }
}
