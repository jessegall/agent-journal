<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\CreateExampleAutomations\CreateExampleAutomationsCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UndoExampleAutomations\UndoExampleAutomationsCommand;
use Domain\Automation\Data\CreateExampleAutomationsData;
use Domain\Automation\Data\MadeAutomationsData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\UndoExampleAutomationsData;
use Domain\Automation\Data\UndoneAutomationsData;
use Domain\Automation\Http\AutomationCommandGuard;
use Domain\Automation\Models\Automation;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Models\Inbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UndoExampleAutomationsCommand::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class UndoExampleAutomationsTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_all_that_nobody_changed_are_deleted(): void
    {
        $undone = $this->undo($this->made());

        $this->assertSame(2, $undone->deletedCount);
        $this->assertSame([], $undone->keptTitles);
        $this->assertSame(0, Automation::query()->count());
    }

    public function test_one_that_somebody_turned_on_stays_and_is_named(): void
    {
        $made = $this->made();
        $changedId = $made->automationIds[1];

        $this->dispatch(new SwitchAutomationCommand($changedId, SwitchAutomationData::new(true, $made->version)));

        $undone = $this->undo($made);

        $this->assertSame(1, $undone->deletedCount);
        $this->assertSame([__('automation.example.notes.name')], $undone->keptTitles);
        $this->assertStringContainsString(__('automation.example.notes.name'), $undone->actionNotice());
        $this->assertSame([$changedId], Automation::query()->pluck('id')->all());
    }

    public function test_one_that_is_deleted_already_does_not_keep_the_other(): void
    {
        $made = $this->made();

        $this->dispatch(new DeleteAutomationCommand($made->automationIds[0]));

        $this->assertSame(1, $this->undo($made)->deletedCount);
        $this->assertSame(0, Automation::query()->count());
    }

    public function test_the_button_beside_the_notice_takes_them_back(): void
    {
        $address = $this->made()->undoAction()->href->get();

        $this->post($address)->assertRedirect();

        $this->assertSame(0, Automation::query()->count());
    }

    public function test_only_who_may_delete_each_of_them_takes_them_back(): void
    {
        $made = $this->made();
        $guard = $this->app->make(AutomationCommandGuard::class);
        $data = UndoExampleAutomationsData::new($made->automationIds, $made->version);
        $command = new UndoExampleAutomationsCommand($data);

        $this->assertTrue($guard->allows($command, $this->current()->actor()));
        $this->assertFalse($guard->allows($command, $this->agentActor()));
    }

    /**
     * Two automations the user just made from examples.
     */
    private function made(): MadeAutomationsData
    {
        [, $home] = $this->workingHome();

        $place = RecordReference::to(Inbox::class, $home)->toText();
        $data = CreateExampleAutomationsData::new($place, ['plan', 'notes'], 'Europe/Amsterdam');

        return $this->dispatch(new CreateExampleAutomationsCommand($data));
    }

    /**
     * What came of taking them back.
     */
    private function undo(MadeAutomationsData $made): UndoneAutomationsData
    {
        $data = UndoExampleAutomationsData::new($made->automationIds, $made->version);

        return $this->dispatch(new UndoExampleAutomationsCommand($data));
    }
}
