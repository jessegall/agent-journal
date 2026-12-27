<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\AutomationFilters;
use Domain\Automation\Commands\RunAutomationDraft\RunAutomationDraftCommand;
use Domain\Automation\Contracts\AutomationApi;
use Domain\Automation\Data\DraftRunData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunAutomationDraftCommand::class)]
final class RunAutomationDraftTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    /**
     * What gives a trial its own status.
     */
    private const string MIGRATION =
        'domain/Automation/database/migrations/2027_02_09_100000_call_what_tries_a_draft_a_trial.php';

    public function test_a_complete_draft_runs_once_and_stays_a_draft(): void
    {
        $draft = $this->draftIn($this->deskOf($this->actor()), self::deskFields());

        $first = $this->ran($draft, 'press');
        $again = $this->ran($draft, 'press');

        $this->assertSame(RunStatus::Succeeded, AutomationRun::query()->sole()->status);
        $this->assertSame($first->at, $again->at);
        $this->assertDatabaseCount('fixture_bookmarks', 1);
        $this->assertDatabaseCount('automation_runs', 1);
        $this->assertSame(1, AutomationDraft::query()->count());

        $trial = Automation::query()->sole();

        $this->assertSame(AutomationStatus::Trial, $trial->status);
        $this->assertTrue($trial->next_at->isEmpty());
        $this->assertSame(0, Automation::offeredQuery()->count());

        $automations = $this->domain(AutomationApi::class);
        $runId = AutomationRun::query()->sole()->id;

        $this->assertTrue($automations->findById($trial->id)->isEmpty());
        $this->assertTrue($automations->exists(AutomationFilters::behindRuns([$runId])));
    }

    public function test_a_trial_of_an_earlier_version_stays_hidden(): void
    {
        $draft = $this->draftIn($this->deskOf($this->actor()), self::deskFields());

        $this->ran($draft, 'press');

        $migration = require base_path(self::MIGRATION);

        $migration->down();
        $this->assertDatabaseHas('automations', ['status' => 'draft']);

        $migration->up();
        $this->assertTrue(Automation::query()->sole()->isTrial());
        $this->assertSame(0, Automation::offeredQuery()->count());
    }

    public function test_a_try_does_not_use_the_one_run_of_the_automation_it_becomes(): void
    {
        $fields = [
            ...self::deskFields(),
            'limit' => 'once',
        ];

        $draft = $this->draftIn($this->deskOf($this->actor()), $fields);

        $this->ran($draft, 'first');
        $this->ran($draft, 'second');

        $automation = $this->turnedOn($this->storedDraft($draft->id));

        $this->assertSame(AutomationStatus::On, $automation->status);
        $this->assertTrue($automation->last_run_at->isEmpty());
        $this->assertSame(2, $automation->runs()->count());
        $this->assertSame(1, Automation::query()->count());
    }

    public function test_a_draft_with_something_left_does_not_run(): void
    {
        $draft = $this->draftIn($this->deskOf($this->actor()));

        $this->assertThrows(fn () => $this->ran($draft, 'press'), ValidationException::class);
        $this->assertDatabaseCount('automation_runs', 0);
    }

    /**
     * The run of the draft for the press.
     */
    private function ran(AutomationDraft $draft, string $press): DraftRunData
    {
        return $this->dispatch(new RunAutomationDraftCommand($draft->id, $draft->version, RunNowData::new($press)));
    }

    /**
     * A complete draft that writes a note at a desk.
     *
     * @return array<string, mixed>
     */
    private static function deskFields(): array
    {
        return [
            ...self::completeFields(),
            'action' => [
                'key' => 'desks.note',
                'input' => ['text' => 'What is missing?'],
            ],
        ];
    }
}
