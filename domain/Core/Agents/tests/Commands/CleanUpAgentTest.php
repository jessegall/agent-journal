<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use Domain\Core\Agents\Commands\CleanUpAgent\CleanUpAgentCommand;
use Domain\Core\Agents\Commands\RecordWorkMessage\RecordWorkMessageCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\CleanUpAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Dto\WorkWords;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\EndProgramsOfAgent;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\AssertsRefusals;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CleanUpAgentCommand::class)]
final class CleanUpAgentTest extends EngineTestCase
{
    use AssertsRefusals;
    use SeedsAssignments;
    use StartsBackgroundProcesses;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_the_agent_above_cleans_up_once_the_work_is_over_and_a_new_message_brings_it_back(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $command = $this->commandFor($child->id);

        $this->assertRefused(__('agents.clean_up.at_work'), $parent, $command);

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->assertTrue($this->asActor($parent, fn (): bool => $this->dispatch($command)->isDismissed));

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'One route is missing.'));
        $this->assertFalse(Agent::query()->findOrFail($child->id)->is_dismissed);
    }

    public function test_the_last_words_of_its_own_turn_leave_it_cleaned_up(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->asActor($parent, fn (): mixed => $this->dispatch($this->commandFor($child->id)));

        $words = WorkWords::message('That was all.', isByAssignee: true);

        $this->dispatch(new RecordWorkMessageCommand($child->id, $words, InboxSubject::of($inboxId)));

        $this->assertTrue(Agent::query()->findOrFail($child->id)->is_dismissed);
    }

    public function test_a_thank_you_after_its_answer_does_not_keep_it(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $reportId = $this->asActor(
            $child,
            fn (): string => $this->replyTo($inboxId, 'The routes are ready.', $briefId),
        );

        $this->asActor($parent, fn (): string => $this->replyTo($inboxId, 'Thank you.', $reportId));

        $this->assertTrue(
            $this->asActor($parent, fn (): bool => $this->dispatch($this->commandFor($child->id))->isDismissed),
        );
    }

    public function test_what_it_still_runs_is_stopped_with_the_clean_up_and_gives_nobody_a_notice(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $processId = $this->backgroundProcessOf($child, $inboxId, 'search', 'grep -r routes app');
        $this->openRun($child, $inboxId);
        $runId = DriverRun::query()->openOfActor($child->actorId())->firstOrFail()->id;
        $this->endTurnsOf($child);
        $this->app->instance(DockerService::class, new SeenDocker());

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->asActor($parent, fn (): mixed => $this->dispatch($this->commandFor($child->id)));

        $process = Process::query()->findOrFail($processId);

        $this->assertFalse($process->status->isPending());
        $this->assertSame(StopReason::CleanedUp, $process->stop_reason->get());

        Queue::assertPushed(
            EndProgramsOfAgent::class,
            static fn (EndProgramsOfAgent $job): bool => $job->runIds === [$runId],
        );
        Queue::assertNotPushed(DeliverNotice::class);
    }

    public function test_one_whose_turn_still_runs_is_not_cleaned_up(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->workInRun($child, 'inbox:elsewhere');

        $this->assertRefused(__('agents.clean_up.at_work'), $parent, $this->commandFor($child->id));
    }

    public function test_one_that_is_kept_stays_until_it_is_no_longer_kept(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $command = $this->commandFor($child->id);

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));
        $this->dispatch(new UpdateAgentCommand($child->id, UpdateAgentData::new(isKept: true)));

        $this->assertRefused(__('agents.clean_up.kept'), $parent, $command);

        $this->dispatch(new UpdateAgentCommand($child->id, UpdateAgentData::new(isKept: false)));
        $this->assertTrue($this->asActor($parent, fn (): bool => $this->dispatch($command)->isDismissed));
    }

    public function test_an_agent_that_is_not_above_it_cannot_and_a_user_can(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $sibling = $this->childOf($parent);
        $command = $this->commandFor($child->id);
        $refusal = __('agents.refused.clean_up_by_other', ['name' => $child->name]);

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The routes are ready.'));

        $this->assertRefused($refusal, $sibling, $command);
        $this->assertRefused($refusal, $child, $command);

        $this->assertTrue($this->asActor($this->newActor(), fn (): bool => $this->dispatch($command)->isDismissed));
    }

    private function commandFor(string $agentId): CleanUpAgentCommand
    {
        return new CleanUpAgentCommand($agentId, CleanUpAgentData::new());
    }
}
