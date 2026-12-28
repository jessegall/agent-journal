<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Events\AgentStartCreated;
use Domain\Core\Agents\Events\AgentStartMoved;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordAgentStartCommand::class)]
final class RecordAgentStartTest extends EngineTestCase
{
    use SeedsInbox;

    private Actor $agent;

    private string $inboxId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = $this->actor();
        $this->inboxId = $this->openInbox('Talk')->id;
    }

    public function test_a_start_holds_only_the_steps_it_needs(): void
    {
        $this->record(StartObservation::running([StartStep::MakeContainer]));

        $this->assertSame([StartStep::MakeContainer], $this->start()->stepsThatAre(StartStepStatus::Running));

        $this->assertSame(
            [StartStep::StartDriver, StartStep::ReadPrompt],
            $this->start()->stepsThatAre(StartStepStatus::Waiting),
        );

        $this->assertCount(3, $this->start()->steps);
    }

    public function test_a_start_that_is_to_come_waits_at_every_step_and_goes_on_as_the_same_one(): void
    {
        $this->record(StartObservation::expected());

        $id = $this->start()->id;

        $this->assertSame(AgentStartStatus::Running, $this->start()->status);
        $this->assertSame(
            [StartStep::MakeContainer, StartStep::StartDriver, StartStep::ReadPrompt],
            $this->start()->stepsThatAre(StartStepStatus::Waiting),
        );

        $this->record(StartObservation::running([StartStep::CopyProject]));

        $this->assertSame($id, $this->start()->id);
        $this->assertSame([StartStep::CopyProject], $this->start()->stepsThatAre(StartStepStatus::Running));
        $this->assertCount(4, $this->start()->steps);
    }

    public function test_two_preparations_run_at_once_and_the_one_that_is_ready_first_is_done(): void
    {
        $this->record(StartObservation::running([StartStep::CopyProject, StartStep::BuildImage]));

        $this->travel(2)->minutes();

        $this->record(StartObservation::running([StartStep::CopyProject]));

        $copy = $this->start()->steps->first();

        $this->assertSame(120, (int) $copy->changedAt->diffInSeconds());
        $this->assertSame([StartStep::BuildImage], $this->start()->stepsThatAre(StartStepStatus::Done));
        $this->assertSame([StartStep::CopyProject], $this->start()->stepsThatAre(StartStepStatus::Running));
    }

    public function test_a_start_that_waits_for_a_folder_says_who_works_there_until_it_goes_on(): void
    {
        $this->record(StartObservation::running([StartStep::WaitForFolder], holderName: new Some('Ada')));

        $this->assertSame(__('agents.starts.doing.folder_held', ['name' => 'Ada']), $this->lineOfStart());

        $this->record(StartObservation::running([StartStep::StartDriver]));

        $this->assertSame(__('agents.starts.doing.driver'), $this->lineOfStart());
    }

    public function test_seeing_the_same_again_changes_nothing(): void
    {
        $this->recordEvents();

        $this->record(StartObservation::running([StartStep::BuildImage]));

        $this->travel(5)->seconds();

        $this->record(StartObservation::running([StartStep::BuildImage]));

        $this->assertRaisedTimes(AgentStartCreated::class, 1);
        $this->assertNotRaised(AgentStartMoved::class);
    }

    public function test_a_failed_start_goes_on_as_the_same_one(): void
    {
        $this->record(StartObservation::running([StartStep::CopyProject, StartStep::BuildImage]));

        $id = $this->start()->id;
        $failure = new StartFailureData('No room.');

        $this->record(StartObservation::failed($failure, [StartStep::BuildImage]));

        $this->assertSame('No room.', $this->start()->failure->get()->reason);
        $this->assertSame([StartStep::BuildImage], $this->start()->stepsThatAre(StartStepStatus::Failed));
        $this->assertContains(StartStep::CopyProject, $this->start()->stepsThatAre(StartStepStatus::Waiting));

        $this->record(StartObservation::running([StartStep::MakeContainer]));

        $this->assertSame($id, $this->start()->id);
        $this->assertTrue($this->start()->failure->isEmpty());
    }

    public function test_a_finished_start_makes_room_for_a_new_one_and_a_finish_alone_begins_none(): void
    {
        $this->record(StartObservation::finished());

        $this->assertFalse(AgentStart::query()->exists());

        $this->record(StartObservation::running([StartStep::StartDriver]));

        $id = $this->start()->id;

        $this->record(StartObservation::finished());

        $this->assertSame(AgentStartStatus::Finished, $this->start()->status);
        $this->assertCount(2, $this->start()->stepsThatAre(StartStepStatus::Done));

        $this->record(StartObservation::running([StartStep::MakeContainer]));

        $this->assertNotSame($id, $this->start()->id);
    }

    /**
     * @param  StartObservation  $observation
     * @return void
     */
    private function record(StartObservation $observation): void
    {
        $this->dispatch(new RecordAgentStartCommand($this->agent->actorId(), $this->inboxId, $observation));
    }

    /**
     * What the chat says the start does now.
     */
    private function lineOfStart(): string
    {
        return StartProgressData::lineOf($this->start()->status, $this->start()->steps->items());
    }

    /**
     * @return AgentStart
     */
    private function start(): AgentStart
    {
        return AgentStart::query()->sole();
    }
}
