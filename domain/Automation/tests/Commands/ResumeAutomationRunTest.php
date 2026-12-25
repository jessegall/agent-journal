<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation\Commands\ResumeAutomationRun\ResumeAutomationRunCommand;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\PicksOccurrences;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ResumeAutomationRunCommand::class)]
final class ResumeAutomationRunTest extends EngineTestCase
{
    use MakesAutomations;
    use PicksOccurrences;
    use SeedsInbox;

    public function test_the_live_turn_does_the_waiting_work(): void
    {
        Queue::fake([PerformAutomationRun::class]);

        $run = $this->waitingRun();

        $this->dispatch(new ResumeAutomationRunCommand($run->id, $run->version, $this->startTurn()));

        Queue::assertPushed(
            PerformAutomationRun::class,
            static fn (PerformAutomationRun $job): bool => $job->runId === $run->id && $job->connection === 'sync',
        );
    }

    public function test_a_turn_that_is_over_does_nothing(): void
    {
        Queue::fake([PerformAutomationRun::class]);

        $run = $this->waitingRun();
        $earlier = $this->startTurn();

        $this->startTurn();

        $this->dispatch(new ResumeAutomationRunCommand($run->id, $run->version, $earlier));

        Queue::assertNotPushed(PerformAutomationRun::class);
    }

    /**
     * A run of an automation of the acting user that waits for its work.
     */
    private function waitingRun(): AutomationRun
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        return $this->admit($automation->id, self::occurrenceOf($automation))->get();
    }

    /**
     * Starts a turn of the acting user, which is the live one from now on.
     */
    private function startTurn(): RunOrigin
    {
        $actor = $this->current()->actor();
        $inbox = $this->openInbox('Talk', $actor);

        return $this->workInRun($actor, $inbox->id)->origin();
    }
}
