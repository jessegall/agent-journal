<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\NoteBriefPause\NoteBriefPauseCommand;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Support\UnansweredMessageSource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\AddsMadeUpGoals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MadeUpGoals;
use Tests\Support\MadeUpRecord;

#[TestSubject(NoteBriefPauseCommand::class)]
final class NoteBriefPauseTest extends EngineTestCase
{
    use AddsMadeUpGoals;
    use SeedsAssignments;
    use SeedsInbox;

    public function test_a_paused_brief_costs_no_tool_uses_and_refuses_nothing_and_goes_on_with_what_was_left(): void
    {
        $this->actor();

        $goals = $this->addMadeUpGoals();
        [$child, $inboxId, $messageId] = $this->childWithABrief($goals);

        $this->takeTheBrief($child, $inboxId, $messageId);

        // The first gives the direction, and the four after it are counted.
        foreach (range(1, 5) as $time) {
            $this->useShell($child);
        }

        Queue::fake([StartWithNotice::class]);

        $this->hold($goals, $child, new Some('No ledger yet'));

        $paused = $this->useShell($child);
        $stopped = $this->stop($child);
        $required = $this->app->make(RequiredGoals::class)->of($child->actorId());
        $restartable = $this->app->make(UnansweredMessageSource::class)->openWorkOf([$child->actorId()]);

        Queue::assertNothingPushed();

        $this->hold($goals, $child, new None());

        $released = $this->useShell($child)->context->getOrElse('');

        Queue::assertPushedTimes(StartWithNotice::class, 1);

        $this->assertNotSame(HookDecision::Deny, $paused->decision);
        $this->assertStringNotContainsString('report', $paused->context->getOrElse(''));
        $this->assertNotSame(HookDecision::Deny, $stopped->decision, $stopped->reason->getOrElse(''));
        $this->assertSame([], $required);
        $this->assertSame([], $restartable);
        $this->assertStringContainsString('on Loan 8', $released);
        $this->assertStringContainsString('6 tool uses', $released);
    }

    /**
     * A child agent that holds a loan and was given a brief about it, with the chat and the brief.
     *
     * @param  MadeUpGoals  $goals
     * @return array{Actor, string, string}
     */
    private function childWithABrief(MadeUpGoals $goals): array
    {
        $account = $this->codexAccount('Agents');
        $parent = $this->agentOn($account);
        $child = $this->agentOn($account);
        $inbox = $this->openInbox('Totals', [$parent, $child]);

        $this->hold($goals, $child, new None());

        // A brief that comes during a turn counts the tools before its report.
        $this->workInRun($child, $inbox->id);

        $data = AssignmentReceiptData::new(
            InboxSubject::of('7'),
            hash('sha256', 'request'),
            hash('sha256', 'brief'),
            originType: 'made_up',
            originId: 'loan',
            originHolderRevision: 1,
        );

        $command = new AssignAgentCommand(
            $parent->id,
            $child->id,
            $inbox->id,
            'Check the receipts.',
            $data,
        );

        $messageId = $this->asActor($parent, fn (): string => $this->dispatch($command)->messageId);

        return [$child, $inbox->id, $messageId];
    }

    /**
     * Has the child hold the loan, paused for the reason when one is given.
     *
     * @param  MadeUpGoals  $goals
     * @param  Actor  $child
     * @param  Option<string>  $reason
     */
    private function hold(MadeUpGoals $goals, Actor $child, Option $reason): void
    {
        $record = new RecordReference('made_up', 'loan');

        $goals->held = [new GoalItem(
            actorId: $child->actorId(),
            record: $record,
            goal: new MadeUpRecord(),
            holderRevision: 1,
            sentence: 'Return it.',
            name: 'Odes',
            priority: 20,
            isActive: $reason->isEmpty(),
            label: new Some('Loan 8'),
            waitReason: $reason,
        )];

        $this->dispatch(new NoteBriefPauseCommand($record));
    }

    /**
     * The child reads its brief.
     */
    private function takeTheBrief(Actor $child, string $inboxId, string $messageId): void
    {
        $command = new ReadMessagesCommand([$inboxId], [$messageId => 1]);

        $this->asActor($child, fn (): mixed => $this->dispatch($command));
    }

    /**
     * The child runs a shell line.
     */
    private function useShell(Actor $child): HookResponse
    {
        return $this->hookOf($child, new HookCall('PreToolUse', [], ToolType::Shell));
    }

    /**
     * The child wants to stop without a word.
     */
    private function stop(Actor $child): HookResponse
    {
        return $this->hookOf($child, new HookCall('Stop', ['last_assistant_message' => ''], ToolType::Other));
    }

    /**
     * Sends the hook call of the child.
     */
    private function hookOf(Actor $child, HookCall $call): HookResponse
    {
        return $this->asActor(
            $child,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($child->actorId(), $call)),
        );
    }
}
