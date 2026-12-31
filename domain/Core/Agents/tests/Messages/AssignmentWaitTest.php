<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\AssignmentWait;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AssignmentWait::class)]
final class AssignmentWaitTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAssignments;
    use StartsBackgroundProcesses;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class, DeliverNotice::class]);
    }

    public function test_a_child_in_a_turn_is_at_work(): void
    {
        [$parent, $child, $inboxId] = $this->reportedFamily();

        $this->openRun($child, $inboxId);

        $this->assertFalse($this->hasWorkingChild($parent));

        $runId = DriverRun::query()->forActors([$child->actorId])->sole()->id;
        $call = HookCall::ofHookType(HookType::PromptSubmitted);

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $this->assertTrue($this->hasWorkingChild($parent));
    }

    public function test_a_native_child_still_running_is_at_work(): void
    {
        $host = $this->host();

        $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));

        $this->assertTrue($this->hasWorkingChild($host));
    }

    public function test_a_child_without_a_report_is_at_work(): void
    {
        [$parent] = $this->assignedFamily();

        $this->assertTrue($this->hasWorkingChild($parent));
    }

    public function test_a_child_that_asks_for_an_answer_is_at_work(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->replyTo($inboxId, 'Which routes?', $briefId, true));

        $this->assertTrue($this->hasWorkingChild($parent));
    }

    public function test_a_child_that_waits_is_at_work(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $processId = $this->backgroundProcessOf($child, $inboxId, 'the test suite', 'npm test');

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The tests run.'));
        $this->endTurnsOf($child);

        $this->assertFalse($this->hasWorkingChild($parent));

        $this->asActor(
            $child,
            fn () => $this->dispatch(new AwaitProcessCommand($processId, new Some($inboxId))),
        );

        $this->assertTrue($this->hasWorkingChild($parent));
    }

    public function test_children_that_are_done_or_cleaned_up_are_not_at_work_and_none_is_read(): void
    {
        [$parent, $child, $inboxId] = $this->reportedFamily();
        $cleanedUp = $this->childOf($parent);

        $this->openRun($child, $inboxId);
        $this->dismissAfterReport($cleanedUp);

        $read = 0;

        Event::listen('eloquent.retrieved: '.Agent::class, static function () use (&$read): void {
            $read++;
        });

        $this->assertFalse($this->hasWorkingChild($parent));
        $this->assertSame(0, $read);
    }

    /**
     * A parent and its child that reported on its work.
     *
     * @return array{AgentResource, AgentResource, string}
     */
    private function reportedFamily(): array
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The work is done.'));

        return [$parent, $child, $inboxId];
    }

    /**
     * Whether a child of the agent is at work.
     */
    private function hasWorkingChild(AgentResource $parent): bool
    {
        return $this->app->make(AssignmentWait::class)->hasWorkingChild($parent->actorId);
    }
}
