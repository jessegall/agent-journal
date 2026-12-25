<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\CleanUpSubagent\CleanUpSubagentCommand;
use Domain\Core\Agents\Commands\RecordSubagentMessage\RecordSubagentMessageCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\CleanUpSubagentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\AssertsRefusals;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CleanUpSubagentCommand::class)]
final class CleanUpSubagentTest extends EngineTestCase
{
    use AssertsRefusals;
    use SeedsAssignments;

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

        $words = SubagentWords::message('That was all.', isBySubagent: true);

        $this->dispatch(new RecordSubagentMessageCommand($child->id, $words, InboxSubject::of($inboxId)));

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

    private function commandFor(string $agentId): CleanUpSubagentCommand
    {
        return new CleanUpSubagentCommand($agentId, CleanUpSubagentData::new());
    }
}
