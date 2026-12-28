<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\HookCall;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Enums\HookType;
use Carbon\CarbonImmutable;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\TryAutomationRunAgain\TryAutomationRunAgainCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationDeleted;
use Domain\Automation\Events\AutomationRunEnded;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\AutomationRun;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Delegation\Automation\StartAgent;
use Domain\Delegation\Automation\StartAgentData;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Jobs\ChildStartDeadline;
use Domain\Delegation\States\StartChildState;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\Facades\Queue;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsStateEventDelivery;

#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(AutomationDomain::class)]
#[CoversClass(StartAgent::class)]
#[TestSubject(StartChildState::class)]
final class StartChildStateTest extends EngineTestCase
{
    use RecordsStateEventDelivery;
    use SeedsInbox;
    use SeedsProfiles;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class, DeliverNotice::class, ChildStartDeadline::class]);
    }

    public function test_only_the_chosen_parent_in_the_home_turn_starts_the_saved_child(): void
    {
        $owner = $this->actor();
        $parent = $this->agentActor();
        $other = $this->agentActor();
        $home = $this->inboxWith($owner, $parent, $other);
        $definition = $this->definition($parent, $home->id);
        $rule = $this->dispatch(new CreateAutomationCommand($definition));
        $action = $this->app->make(StartAgent::class);
        $this->assertSame('parent', $action->describe()->assigneeField->get());
        $now = new RunAutomationNowCommand($rule->id, new RunNowData('start-child'));

        $first = $this->dispatch($now);
        $again = $this->dispatch($now);

        $this->assertSame($first->id, $again->id);
        $this->assertSame(RunStatus::Waiting, $this->runStatus($first->id));
        $this->assertDatabaseCount('agent_assignments', 0);
        Queue::assertPushed(DeliverNotice::class, 1);
        Queue::assertPushed(
            DeliverNotice::class,
            static fn (DeliverNotice $job): bool => $job->actorId === $parent->actorId() && $job->inboxId === $home->id,
        );

        $otherInbox = $this->inboxWith($owner, $parent);
        $this->prompt($parent, $this->workInRun($parent, $otherInbox->id));
        $this->prompt($other, $this->workInRun($other, $home->id));
        $this->assertSame(RunStatus::Waiting, $this->runStatus($first->id));
        $this->assertDatabaseCount('agent_assignments', 0);

        $this->travel(11)->minutes();
        $this->app->call([new PerformAutomationRun($first->id), 'handle']);
        Queue::assertPushed(DeliverNotice::class, 2);

        $turn = $this->workInRun($parent, $home->id);
        $this->prompt($parent, $turn);
        $this->prompt($parent, $turn);
        $assignment = AgentAssignment::query()->sole();
        $receipt = RecordReference::to(Inbox::class, $assignment->inbox_id);
        $run = AutomationRun::query()->findOrFail($first->id);

        $this->assertSame(RunStatus::Succeeded, $run->status);
        $this->assertSame($receipt->toText(), $run->receipt->get());
        $this->assertDatabaseHas('messages', [
            'inbox_id' => $assignment->inbox_id,
            'body' => 'Review the release notes.',
        ]);
        $frames = $this->app->make(KnownFrameReader::class)->statesOf($parent);
        $this->assertFalse(array_any($frames, static fn ($frame): bool => $frame instanceof StartChildState));
    }

    public function test_a_child_already_dispatched_for_the_request_becomes_the_receipt(): void
    {
        $owner = $this->actor();
        $parent = $this->agentActor();
        $home = $this->inboxWith($owner, $parent);
        $definition = $this->definition($parent, $home->id);
        $rule = $this->dispatch(new CreateAutomationCommand($definition));
        $first = $this->dispatch(new RunAutomationNowCommand($rule->id, new RunNowData('recover')));
        $turn = $this->workInRun($parent, $home->id);
        $saved = StartAgentData::read($rule->action->input, app(Factory::class));
        $data = $saved->dispatchData($first->id);
        $command = new DispatchAgentCommand($saved->profile, $data);
        $child = $this->asActor($parent, fn () => $this->dispatch($command));

        $this->prompt($parent, $turn);

        $receipt = RecordReference::to(Inbox::class, $child->inboxId);
        $run = AutomationRun::query()->findOrFail($first->id);
        $this->assertSame(RunStatus::Succeeded, $run->status);
        $this->assertSame($receipt->toText(), $run->receipt->get());
        $this->assertDatabaseCount('agent_assignments', 1);
    }

    public function test_a_paused_rule_cannot_dispatch_from_an_already_installed_state(): void
    {
        $owner = $this->actor();
        $parent = $this->agentActor();
        $other = $this->agentActor();
        $home = $this->inboxWith($owner, $parent, $other);
        $otherRunId = $this->startOtherRun($other, $home->id);
        $definition = $this->definition($parent, $home->id);
        $rule = $this->dispatch(new CreateAutomationCommand($definition));
        $run = $this->dispatch(new RunAutomationNowCommand($rule->id, new RunNowData('pause')));
        $pause = SwitchAutomationData::new(false, $rule->version);
        $recipients = $this->recordStateEventDelivery(AutomationRunEnded::class);
        $this->dispatch(new SwitchAutomationCommand($rule->id, $pause));

        $this->prompt($parent, $this->workInRun($parent, $home->id));

        $this->assertSame(RunStatus::Cancelled, $this->runStatus($run->id));
        $this->assertSame(RunStatus::Waiting, $this->runStatus($otherRunId));
        $this->assertDatabaseCount('agent_assignments', 0);
        $this->assertSame([$parent->actorId()], $recipients->all());
    }

    public function test_deleting_an_automation_reaches_only_actors_waiting_for_one_of_its_runs(): void
    {
        $owner = $this->actor();
        $parent = $this->agentActor();
        $other = $this->agentActor();
        $home = $this->inboxWith($owner, $parent, $other);
        $otherRunId = $this->startOtherRun($other, $home->id);
        $definition = $this->definition($parent, $home->id);
        $rule = $this->dispatch(new CreateAutomationCommand($definition));
        $this->dispatch(new RunAutomationNowCommand($rule->id, new RunNowData('delete')));
        $recipients = $this->recordStateEventDelivery(AutomationDeleted::class);

        $this->dispatch(new DeleteAutomationCommand($rule->id));

        $this->assertSame(RunStatus::Waiting, $this->runStatus($otherRunId));
        $this->assertSame([$parent->actorId()], $recipients->all());
    }

    /**
     * Gives another actor a waiting run in the same home.
     */
    private function startOtherRun(Actor $actor, string $inboxId): string
    {
        $definition = $this->definition($actor, $inboxId);
        $rule = $this->dispatch(new CreateAutomationCommand($definition));
        $run = $this->dispatch(new RunAutomationNowCommand($rule->id, new RunNowData('other')));

        return $run->id;
    }

    public function test_losing_access_to_the_chat_refuses_the_pending_start(): void
    {
        $owner = $this->actor();
        $parent = $this->agentActor();
        $home = $this->inboxWith($owner, $parent);
        $definition = $this->definition($parent, $home->id);
        $rule = $this->dispatch(new CreateAutomationCommand($definition));
        $run = $this->dispatch(new RunAutomationNowCommand($rule->id, new RunNowData('remove-parent')));
        $turn = $this->workInRun($parent, $home->id);
        $this->domain(InboxesApi::class)->removeMember($home->id, $parent->actorId());

        $this->prompt($parent, $turn);

        $this->assertSame(RunStatus::Failed, $this->runStatus($run->id));
        $this->assertDatabaseCount('agent_assignments', 0);
    }

    public function test_an_expired_request_cannot_dispatch_and_can_be_retried(): void
    {
        $owner = $this->actor();
        $parent = $this->agentActor();
        $home = $this->inboxWith($owner, $parent);
        $definition = $this->definition($parent, $home->id);
        $rule = $this->dispatch(new CreateAutomationCommand($definition));
        $run = $this->dispatch(new RunAutomationNowCommand($rule->id, new RunNowData('expire')));

        $deadline = Queue::pushed(ChildStartDeadline::class)->sole();
        $this->travel(29)->minutes();
        $this->assertSame(RunStatus::Waiting, $this->runStatus($run->id));

        $this->travel(1)->minute();
        $this->app->call([$deadline, 'handle']);

        $this->assertSame(RunStatus::Failed, $this->runStatus($run->id));
        $this->assertDatabaseCount('agent_assignments', 0);

        $retry = new TryAutomationRunAgainCommand($rule->id, $run->id);
        $this->dispatch($retry);
        $this->app->call([$deadline, 'handle']);
        $this->prompt($parent, $this->workInRun($parent, $home->id));

        $this->assertSame(RunStatus::Succeeded, $this->runStatus($run->id));
        $this->assertDatabaseCount('agent_assignments', 1);
    }

    public function test_an_agent_made_rule_waits_for_its_owner_before_it_can_request_a_child(): void
    {
        $owner = $this->actor();
        $parent = $this->agentActor();
        $home = $this->inboxWith($owner, $parent);
        $turn = $this->workInRun($parent, $home->id);
        $definition = $this->definition($parent, $home->id);
        $create = new CreateAutomationCommand($definition);
        $rule = $this->asActor($parent, fn () => $this->dispatch($create));
        $now = new RunAutomationNowCommand($rule->id, new RunNowData('approved-child'));

        $this->assertSame(AutomationStatus::NeedsYou, $rule->status);
        $this->assertThrows(fn () => $this->dispatch($now), AutomationRefused::class);
        Queue::assertNotPushed(DeliverNotice::class);

        $this->dispatch(new DecideAutomationReachCommand($rule->id, $rule->version, true));
        $first = $this->dispatch($now);
        $this->prompt($parent, $turn);

        $this->assertSame(RunStatus::Succeeded, $this->runStatus($first->id));
        $this->assertDatabaseCount('agent_assignments', 1);
    }

    public function test_the_parent_is_also_found_by_the_id_of_the_agent(): void
    {
        $owner = $this->actor();
        $parent = $this->agentActor();
        $chat = RecordReference::to(Inbox::class, $this->inboxWith($owner, $parent)->id);
        $filters = AgentFilters::forActors($parent->actorId());
        $agent = $this->app->make(AgentsApi::class)->findFirst($filters)->get();
        $input = [...$this->definition($parent, $chat->id)->action->input, 'parent' => $agent->id];

        $chosen = $this->app->make(StartAgent::class)->choose($owner, $chat, $input);

        $this->assertSame($parent->actorId(), $chosen['parent']);
    }

    public function test_the_form_offers_only_the_agents_of_who_fills_it_in(): void
    {
        $this->actor();
        $this->agentActor();
        $this->actor();

        $agent = $this->agentActor();
        $parents = $this->app->make(StartAgent::class)->fields()[0]->options;

        $this->assertSame([$agent->actorId()], array_column($parents, 'value'));
    }

    /**
     * Sends the prompt hook from the chosen test driver run.
     */
    private function prompt(Actor $actor, DriverRun $turn): void
    {
        $call = HookCall::ofHookType(HookType::PromptSubmitted);
        $command = new ReceiveHookCallCommand($turn->id, $call);
        $this->asActor($actor, fn () => $this->dispatch($command));
    }

    /**
     * The state of the saved run after any synchronous hook or queue work.
     */
    private function runStatus(string $runId): RunStatus
    {
        return AutomationRun::query()->findOrFail($runId)->status;
    }

    /**
     * A scheduled automation with a fixed parent, profile and job.
     */
    private function definition(Actor $parent, string $inboxId): CreateAutomationData
    {
        $place = RecordReference::to(Inbox::class, $inboxId);
        $schedule = CarbonImmutable::now()->addHour();
        $trigger = TimeTriggerData::at($schedule, 'UTC');
        $profile = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => ['tools' => ['read']],
        ]);

        $action = new ChosenActionData(StartAgent::KEY, [
            'parent' => $parent->actorId(),
            'profile' => $profile->id,
            'role' => 'Release reviewer',
            'work' => 'Review the release notes.',
        ]);

        return CreateAutomationData::new('Review the release', $place->toText(), $trigger, $action);
    }
}
